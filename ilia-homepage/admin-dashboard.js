/* Admin dashboard (/admin): fills in the counts from GET /api/admin/stats. Needs admin.js first. */
(function () {
  var A = window.Admin;

  function set(id, value) {
    var el = document.getElementById(id);
    if (el) el.textContent = String(value);
  }

  A.ready.then(function () {
    return A.api("GET", "/admin/stats");
  }).then(function (res) {
    if (!res.ok) return A.show("error", A.messageOf(res));
    var s = res.data;
    set("stat-published", s.posts.published);
    set("stat-draft", s.posts.draft);
    set("stat-scheduled", s.posts.scheduled);
    set("stat-albums", s.albums.total);
    set("stat-visible", s.albums.visible);
    set("stat-photos", s.photos.albums + s.photos.ambebi);
    set("stat-photos-albums", s.photos.albums);
    set("stat-photos-ambebi", s.photos.ambebi);
  });
})();
