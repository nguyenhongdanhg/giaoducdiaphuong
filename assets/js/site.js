/* Cửa sổ xem ảnh / bản đồ dùng chung cho trang đọc và bộ sưu tập.
   Mọi nội dung chèn vào đều dựng bằng DOM + textContent nên không chèn được HTML lạ. */
(function () {
  var modal = document.getElementById('siteModal');
  if (!modal) return;
  var body = document.getElementById('siteModalBody');

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }

  function open(nodes) {
    body.replaceChildren.apply(body, nodes);
    modal.hidden = false;
    document.documentElement.classList.add('modal-open');
  }

  function close() {
    if (modal.hidden) return;
    modal.hidden = true;
    body.replaceChildren();
    document.documentElement.classList.remove('modal-open');
  }

  window.siteOpen = open;
  window.siteClose = close;

  // Ảnh phóng to
  document.addEventListener('click', function (ev) {
    var img = ev.target.closest('.media-zoom');
    if (img) {
      var pic = el('img', 'mm-img');
      pic.src = img.getAttribute('data-full') || img.src;
      pic.alt = img.alt || '';
      var nodes = [pic];
      if (img.getAttribute('data-caption')) nodes.push(el('p', 'mm-cap', img.getAttribute('data-caption')));
      open(nodes);
      return;
    }

    // Địa danh → bản đồ
    var pin = ev.target.closest('.place-pin');
    if (pin) {
      var lat = parseFloat(pin.getAttribute('data-lat'));
      var lng = parseFloat(pin.getAttribute('data-lng'));
      var name = pin.getAttribute('data-name') || '';
      var addr = pin.getAttribute('data-addr') || '';
      var d = 0.02;
      var bbox = [lng - d, lat - d, lng + d, lat + d].join('%2C');
      var frame = el('iframe', 'mm-map');
      frame.src = 'https://www.openstreetmap.org/export/embed.html?bbox=' + bbox + '&layer=mapnik&marker=' + lat + '%2C' + lng;
      frame.loading = 'lazy';
      frame.title = 'Bản đồ ' + name;
      var link = el('a', 'btn', 'Mở Google Maps →');
      link.href = 'https://www.google.com/maps/search/?api=1&query=' + lat + '%2C' + lng;
      link.target = '_blank';
      link.rel = 'noopener';
      open([el('h3', 'mm-title', name), el('p', 'mm-sub', addr), frame, link]);
      return;
    }

    if (ev.target.closest('.mm-close') || ev.target === modal) close();
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') close();
  });
})();
