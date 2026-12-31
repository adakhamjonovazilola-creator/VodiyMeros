/*
 * MEROS — sayt skripti (jQuery 3.7)
 *
 * Barcha ma'lumotlar serverdan (PHP + MySQL) AJAX orqali olinadi — JS ichida ma'lumot massivi yo'q:
 *   GET  api/categories.php          → filtr tugmalari (Tarixiy, Tabiat, Madaniyat)
 *   GET  api/regions.php?q=&category= → hududlar ro'yxati (qidiruv va filtr serverda bajariladi)
 *   POST contact.php                  → aloqa formasi (server validatsiyasi, MySQL ga saqlash)
 *
 * "Saqlanganlar" (sevimlilar) brauzerning localStorage xotirasida saqlanadi.
 */
$(function () {
  'use strict';

  var API = {
    regions: 'api/regions.php',
    categories: 'api/categories.php',
    contact: 'contact.php'
  };
  var FAVORITES_KEY = 'merosFavorites';
  var THEME_KEY = 'merosDark';
  var SEARCH_DELAY = 300; // ms: har bir harfda emas, yozib bo'lgach so'rov yuboriladi

  var $grid = $('#regionGrid');
  var $gridStatus = $('#gridStatus');
  var $emptyState = $('#emptyState');
  var $search = $('#searchInput');
  var $filters = $('#filters');
  var $favoritesButton = $('#favoritesOnly');
  var $modal = $('#regionModal');
  var $form = $('#contactForm');
  var $formMessage = $('#formMessage');
  var $contactRegion = $('#contactRegion');

  var state = {
    regions: [],          // serverdan kelgan joriy ro'yxat
    positions: {},        // hudud id → umumiy ro'yxatdagi tartib raqami (01, 02 …)
    total: 0,
    category: 'all',
    query: '',
    onlyFavorites: false,
    favorites: [],
    request: null,        // davom etayotgan AJAX so'rov (yangisi kelsa, eskisi bekor qilinadi)
    lastFocused: null     // modal yopilganda fokus qaytadigan element
  };

  /* ================= localStorage: xatoga chidamli o'qish/yozish ================= */

  // localStorage o'chirilgan yoki to'lgan bo'lsa ham skript to'xtamasligi uchun
  var storage = {
    get: function (key) {
      try { return window.localStorage.getItem(key); } catch (error) { return null; }
    },
    set: function (key, value) {
      try { window.localStorage.setItem(key, value); } catch (error) { /* e'tiborsiz qoldiramiz */ }
    },
    remove: function (key) {
      try { window.localStorage.removeItem(key); } catch (error) { /* e'tiborsiz qoldiramiz */ }
    }
  };

  /**
   * merosFavorites ni xavfsiz o'qiydi. Qiymat buzilgan bo'lsa (noto'g'ri JSON, massiv emas),
   * JSON.parse xatosi ushlanadi, buzuq qiymat o'chiriladi va bo'sh ro'yxat qaytariladi.
   */
  function readFavorites() {
    var raw = storage.get(FAVORITES_KEY);
    if (!raw) {
      return [];
    }
    try {
      var parsed = JSON.parse(raw);
      if (!Array.isArray(parsed)) {
        throw new TypeError('merosFavorites massiv emas');
      }
      return parsed
        .map(String)
        .filter(function (id) { return /^\d+$/.test(id); })
        .filter(function (id, index, list) { return list.indexOf(id) === index; });
    } catch (error) {
      if (window.console) {
        console.warn('Saqlanganlar ro‘yxati buzilgan edi va tozalandi:', error.message);
      }
      storage.remove(FAVORITES_KEY);
      return [];
    }
  }

  function saveFavorites() {
    storage.set(FAVORITES_KEY, JSON.stringify(state.favorites));
  }

  function isFavorite(id) {
    return state.favorites.indexOf(String(id)) !== -1;
  }

  state.favorites = readFavorites();

  /* ================= Hududlar ro'yxati (AJAX) ================= */

  function showGridStatus(message, type) {
    $gridStatus.removeClass('is-error').empty();
    if (!message) {
      $gridStatus.hide();
      return;
    }
    $gridStatus.text(message).toggleClass('is-error', type === 'error').show();
    if (type === 'error') {
      $('<button type="button" class="retry-btn">Qayta urinish</button>')
        .on('click', loadRegions)
        .appendTo($gridStatus);
    }
  }

  function connectionErrorMessage(xhr) {
    if (window.location.protocol === 'file:') {
      return 'Sayt fayl sifatida ochilgan, shuning uchun PHP ishlamaydi. Loyihani XAMPP orqali oching: http://localhost/Vodiy-Meros/';
    }
    if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
      return xhr.responseJSON.message;
    }
    if (xhr && xhr.status === 404) {
      return 'API fayli topilmadi (404). Loyiha papkasi to‘liq ko‘chirilganini tekshiring.';
    }
    return 'Hududlarni yuklab bo‘lmadi. XAMPP da Apache va MySQL yoqilganini tekshiring.';
  }

  function loadRegions() {
    if (state.request) {
      state.request.abort();
    }

    var isFirstLoad = state.regions.length === 0;
    if (isFirstLoad) {
      showGridStatus('Hududlar yuklanmoqda…');
    }
    $grid.addClass('is-loading').attr('aria-busy', 'true');

    var request = $.ajax({
      url: API.regions,
      method: 'GET',
      dataType: 'json',
      timeout: 10000,
      data: {
        q: state.query,
        category: state.category
      }
    });
    state.request = request;

    request
      .done(function (response) {
        if (!response || !response.success) {
          showGridStatus(connectionErrorMessage({ responseJSON: response }), 'error');
          return;
        }
        var isUnfiltered = state.query === '' && state.category === 'all';
        state.regions = response.data;
        state.total = response.meta.total_regions;

        if (isUnfiltered) {
          rememberPositions(response.data);
          pruneFavorites(response.data);
          fillRegionSelect(response.data);
        }
        updateStats(response.meta);
        showGridStatus('');
        renderRegions();
      })
      .fail(function (xhr, textStatus) {
        if (textStatus === 'abort') {
          return; // yangi so'rov boshlangan — bu normal holat
        }
        $grid.empty();
        $emptyState.hide();
        showGridStatus(connectionErrorMessage(xhr), 'error');
      })
      .always(function () {
        if (state.request === request) {
          state.request = null;
          $grid.removeClass('is-loading').attr('aria-busy', 'false');
        }
      });
  }

  function rememberPositions(regions) {
    state.positions = {};
    $.each(regions, function (index, region) {
      state.positions[region.id] = index + 1;
    });
  }

  // O'chirilgan hududlar "Saqlanganlar" da qolib ketmasligi uchun
  function pruneFavorites(regions) {
    var ids = $.map(regions, function (region) { return String(region.id); });
    var cleaned = state.favorites.filter(function (id) { return ids.indexOf(id) !== -1; });
    if (cleaned.length !== state.favorites.length) {
      state.favorites = cleaned;
      saveFavorites();
    }
  }

  function updateStats(meta) {
    $('[data-stat="regions"]').text(meta.total_regions);
    $('[data-stat="attractions"]').text(meta.total_attractions);
    $('#allCount').text(meta.total_regions);
  }

  function pad(number) {
    return number < 10 ? '0' + number : String(number);
  }

  /**
   * Wikimedia "Special:FilePath" havolasi rasmni asl o'lchamida (ba'zan 8000px, bir necha MB) beradi.
   * ?width= qo'shilsa, server kichraytirilgan nusxani qaytaradi — sahifa ancha tez yuklanadi.
   */
  function sizedImage(url, width) {
    if (typeof url !== 'string' || url.indexOf('/Special:FilePath/') === -1 || /[?&]width=/.test(url)) {
      return url;
    }
    return url + (url.indexOf('?') === -1 ? '?' : '&') + 'width=' + width;
  }

  /** Bitta karta. Matnlar .text() orqali qo'yiladi — bazadagi ma'lumot HTML sifatida bajarilmaydi (XSS himoyasi). */
  function buildCard(region, index) {
    var id = String(region.id);
    var number = pad(state.positions[region.id] || index + 1);
    var total = pad(state.total || state.regions.length);
    var saved = isFavorite(id);

    var $image = $('<div class="card-image">');
    var $img = $('<img loading="lazy">').attr('alt', region.image_alt || region.name);
    // Rasm ochilmasa, uning o'rnida hudud nomi yozilgan zaxira fon ko'rsatiladi
    $img.on('error', function () { $image.addClass('image-unavailable'); });
    $img.attr('src', sizedImage(region.image_url, 800));

    $image.append(
      $img,
      $('<span class="image-fallback" aria-hidden="true">').text(region.name),
      $('<span class="card-number">').text(number),
      $('<button type="button" class="favorite">')
        .toggleClass('saved', saved)
        .attr({ 'aria-pressed': saved, 'aria-label': (saved ? 'Saqlanganlardan olib tashlash: ' : 'Saqlash: ') + region.name })
        .text(saved ? '♥' : '♡'),
      $('<span class="image-tag">').text(region.image_tag || '')
    );

    var $info = $('<div class="card-info">').append(
      $('<div class="card-top">').append(
        $('<span>').text(region.city),
        $('<span>').text(number + ' / ' + total)
      ),
      $('<h3>').text(region.name),
      $('<p>').text(region.description),
      $('<button type="button" class="discover">').attr('data-id', id)
        .append('Hududni ko‘rish ', $('<span aria-hidden="true">').text('↗'))
    );

    return $('<article class="region-card reveal">')
      .attr({ 'data-id': id, 'data-kind': region.categories.join(' ') })
      .append($image, $info);
  }

  function renderRegions() {
    var list = state.regions;
    if (state.onlyFavorites) {
      list = list.filter(function (region) { return isFavorite(region.id); });
    }

    var cards = $.map(list, buildCard);
    $grid.empty().append(cards);
    observeReveal($grid.find('.reveal'));
    updateFavoriteCount();

    if (list.length === 0) {
      $emptyState.text(state.onlyFavorites && state.favorites.length === 0
        ? 'Hali hech qaysi hudud saqlanmagan. Kartadagi ♡ tugmasini bosing.'
        : 'So‘rovingiz bo‘yicha hudud topilmadi.').show();
    } else {
      $emptyState.hide();
    }
  }

  function updateFavoriteCount() {
    $('#favCount').text(state.favorites.length);
  }

  /* ================= Filtr tugmalari (bazadagi turlardan) ================= */

  function loadCategories(attempt) {
    attempt = attempt || 1;
    $.ajax({ url: API.categories, method: 'GET', dataType: 'json', timeout: 8000 })
      .done(function (response) {
        if (!response || !response.success) {
          return;
        }
        $filters.find('.filter:not([data-filter="all"])').remove();
        $.each(response.data, function (index, category) {
          $('<button type="button" class="filter">')
            .attr({ 'data-filter': category.slug, 'aria-pressed': 'false' })
            .append(document.createTextNode(category.name + ' '), $('<span>').text(category.region_count))
            .appendTo($filters);
        });
      })
      .fail(function () {
        // Tarmoq bir zum uzilgan bo'lsa, filtr tugmalari yo'qolib qolmasligi uchun yana 2 marta urinamiz.
        // Server umuman ishlamasa, xato xabarini hududlar ro'yxati ko'rsatadi.
        if (attempt < 3) {
          setTimeout(function () { loadCategories(attempt + 1); }, 1500 * attempt);
        }
      });
  }

  $filters.on('click', '.filter', function () {
    var $button = $(this);
    $filters.find('.filter').removeClass('active').attr('aria-pressed', 'false');
    $button.addClass('active').attr('aria-pressed', 'true');
    state.category = String($button.data('filter'));
    state.onlyFavorites = false;
    $favoritesButton.removeClass('selected').attr('aria-pressed', 'false');
    loadRegions();
  });

  /* ================= Qidiruv ================= */

  var searchTimer = null;
  $search.on('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      var query = $.trim($search.val());
      if (query !== state.query) {
        state.query = query;
        loadRegions();
      }
    }, SEARCH_DELAY);
  });

  // ⌘K (Mac) yoki Ctrl+K — qidiruv maydoniga o'tish
  $(document).on('keydown', function (event) {
    if ((event.metaKey || event.ctrlKey) && String(event.key).toLowerCase() === 'k') {
      event.preventDefault();
      $search.trigger('focus').trigger('select');
    }
  });

  /* ================= Saqlanganlar ================= */

  $favoritesButton.on('click', function () {
    state.onlyFavorites = !state.onlyFavorites;
    $(this).toggleClass('selected', state.onlyFavorites).attr('aria-pressed', String(state.onlyFavorites));
    renderRegions();
  });

  $grid.on('click', '.favorite', function (event) {
    event.stopPropagation();
    var $button = $(this);
    var id = String($button.closest('.region-card').data('id'));
    var region = findRegion(id);
    state.favorites = isFavorite(id)
      ? state.favorites.filter(function (item) { return item !== id; })
      : state.favorites.concat(id);
    saveFavorites();

    if (state.onlyFavorites) {
      renderRegions(); // olib tashlangan karta ro'yxatdan yo'qolishi kerak
      return;
    }
    // Faqat tugmani yangilaymiz — butun ro'yxatni qayta chizish shart emas
    var saved = isFavorite(id);
    $button.toggleClass('saved', saved)
      .attr({ 'aria-pressed': saved, 'aria-label': (saved ? 'Saqlanganlardan olib tashlash: ' : 'Saqlash: ') + (region ? region.name : '') })
      .text(saved ? '♥' : '♡');
    updateFavoriteCount();
  });

  /* ================= Modal oyna ================= */

  function findRegion(id) {
    id = Number(id);
    for (var i = 0; i < state.regions.length; i++) {
      if (state.regions[i].id === id) {
        return state.regions[i];
      }
    }
    return null;
  }

  function openRegion(id) {
    var region = findRegion(id);
    if (!region) {
      return;
    }
    state.lastFocused = document.activeElement;

    $('#modalCity').text(region.city.toUpperCase() + ' · O‘ZBEKISTON');
    $('#modalTitle').text(region.name);
    $('#modalDescription').text(region.description);
    $('#modalImage').attr({ src: sizedImage(region.image_url, 1200), alt: region.image_alt || region.name });

    var $places = $('#modalPlaces').empty();
    $.each(region.attractions, function (index, place) {
      $('<span>')
        .addClass('place-' + place.category)
        .attr('title', place.category_name + (place.description ? ' — ' + place.description : ''))
        .text(place.name)
        .appendTo($places);
    });

    $modal.data('regionId', region.id).addClass('open').attr('aria-hidden', 'false');
    $('body').css('overflow', 'hidden');
    $modal.find('.modal-close').trigger('focus');
  }

  function closeModal() {
    if (!$modal.hasClass('open')) {
      return;
    }
    $modal.removeClass('open').attr('aria-hidden', 'true');
    $('body').css('overflow', '');
    if (state.lastFocused && document.body.contains(state.lastFocused)) {
      state.lastFocused.focus();
    }
  }

  $grid.on('click', '.discover', function () {
    openRegion($(this).data('id'));
  });
  $('.modal-close, .modal-backdrop').on('click', closeModal);
  $(document).on('keydown', function (event) {
    if (event.key === 'Escape') {
      closeModal();
    }
  });

  // "Sayohat haqida so'rash": aloqa formasida shu hudud avtomatik tanlanadi
  $modal.on('click', '.modal-link', function () {
    var regionId = $modal.data('regionId');
    closeModal();
    if (regionId) {
      $contactRegion.val(String(regionId));
    }
    setTimeout(function () { $form.find('[name="name"]').trigger('focus'); }, 400);
  });

  /* ================= Aloqa formasi (AJAX → contact.php) ================= */

  function fillRegionSelect(regions) {
    var current = $contactRegion.val();
    $contactRegion.find('option:not(:first)').remove();
    $.each(regions, function (index, region) {
      $('<option>').val(region.id).text(region.name).appendTo($contactRegion);
    });
    $contactRegion.val(current);
  }

  function clearFieldErrors() {
    $form.find('.field-error').text('');
    $form.find('[aria-invalid]').removeAttr('aria-invalid');
  }

  function showFieldErrors(errors) {
    var first = null;
    $.each(errors, function (field, message) {
      var $field = $form.find('[name="' + field + '"]');
      $field.attr('aria-invalid', 'true');
      $form.find('[data-error-for="' + field + '"]').text(message);
      first = first || $field;
    });
    if (first) {
      first.trigger('focus');
    }
  }

  function showFormMessage(message, type) {
    $formMessage.text(message).removeClass('is-error is-success').addClass(type ? 'is-' + type : '');
  }

  $form.on('submit', function (event) {
    event.preventDefault();
    var $button = $form.find('[type="submit"]');

    clearFieldErrors();
    showFormMessage('Yuborilmoqda…');
    $button.prop('disabled', true).addClass('is-busy');

    $.ajax({
      url: API.contact,
      method: 'POST',
      data: $form.serialize(),
      dataType: 'json',
      timeout: 15000
    })
      .done(function (response) {
        showFormMessage(response.message || 'Xabaringiz yuborildi.', 'success');
        $form[0].reset();
      })
      .fail(function (xhr) {
        var response = xhr.responseJSON;
        if (response && response.errors) {
          showFieldErrors(response.errors);
        }
        var message = response && response.message
          ? response.message
          : (window.location.protocol === 'file:'
            ? 'Forma ishlashi uchun saytni XAMPP orqali oching: http://localhost/Vodiy-Meros/'
            : 'Server bilan bog‘lanib bo‘lmadi. XAMPP da Apache va MySQL yoqilganini tekshiring.');
        showFormMessage(message, 'error');
      })
      .always(function () {
        $button.prop('disabled', false).removeClass('is-busy');
      });
  });

  // Xato ko'rsatilgan maydonni tuzatishni boshlaganda xato matni yo'qoladi
  $form.on('input change', 'input, textarea, select', function () {
    $(this).removeAttr('aria-invalid');
    $form.find('[data-error-for="' + this.name + '"]').text('');
  });

  /* ================= Interfeys: mavzu, menyu, yuqoriga, animatsiya ================= */

  if (storage.get(THEME_KEY) === '1') {
    $('body').addClass('dark');
  }
  $('#themeToggle').on('click', function () {
    $('body').toggleClass('dark');
    storage.set(THEME_KEY, $('body').hasClass('dark') ? '1' : '0');
  });

  $('.menu-toggle').on('click', function () {
    var open = $('.nav-links').toggleClass('open').hasClass('open');
    $(this).attr('aria-expanded', String(open));
  });
  $('.nav-links a').on('click', function () {
    $('.nav-links').removeClass('open');
    $('.menu-toggle').attr('aria-expanded', 'false');
  });

  $(window).on('scroll', function () {
    $('#backTop').toggleClass('show', $(window).scrollTop() > 500);
  });
  $('#backTop').on('click', function () {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // Scroll paytida paydo bo'lish animatsiyasi
  var observer = 'IntersectionObserver' in window
    ? new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 })
    : null;

  function observeReveal($elements) {
    $elements.each(function () {
      if (observer) {
        observer.observe(this);
      } else {
        this.classList.add('visible');
      }
    });
  }

  observeReveal($('.reveal'));

  /* ================= Ishga tushirish ================= */
  updateFavoriteCount();
  loadCategories();
  loadRegions();
});
