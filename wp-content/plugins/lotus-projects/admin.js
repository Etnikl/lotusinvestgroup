jQuery(function ($) {
  function sync(box) {
    box.find('input[type=hidden]').val(box.find('.lp-thumbs li').map(function () { return $(this).data('id'); }).get().join(','));
  }
  $(document)
    .on('click', '.lp-pick', function () {
      var box = $(this).closest('.lp-media'), many = !!box.data('multiple');
      var frame = wp.media({ multiple: many ? 'add' : false, library: { type: 'image' } });
      frame.on('select', function () {
        var list = box.find('.lp-thumbs');
        if (!many) list.empty();
        frame.state().get('selection').each(function (m) {
          var a = m.toJSON();
          if (list.find('li[data-id="' + a.id + '"]').length) return;
          var src = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
          $('<li>').attr('data-id', a.id)
            .append($('<img>').attr('src', src))
            .append('<button type="button" class="lp-x" aria-label="Remove image">×</button>')
            .appendTo(list);
        });
        sync(box);
      });
      frame.open();
    })
    .on('click', '.lp-x', function () {
      var box = $(this).closest('.lp-media');
      $(this).parent().remove();
      sync(box);
    })
    .on('click', '.lp-add', function () {
      var list = $(this).closest('.lp-list');
      list.children('.lp-rows').append(list.children('template').html().split('__i__').join('n' + Date.now()));
    })
    .on('click', '.lp-del', function () { $(this).closest('.lp-row').remove(); })
    .on('click', '.lp-up', function () { var r = $(this).closest('.lp-row'); r.prev('.lp-row').before(r); })
    .on('click', '.lp-down', function () { var r = $(this).closest('.lp-row'); r.next('.lp-row').after(r); });

  // Drag to reorder gallery photos.
  if ($.fn.sortable) $('.lp-gallery .lp-thumbs').sortable({ update: function () { sync($(this).closest('.lp-media')); } });
});
