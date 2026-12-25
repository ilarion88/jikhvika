/* Admin: list of albums (/admin/albums): cover, title, status, photo count, edit link.
   Needs js/admin/admin.js (loaded by the admin layout). */
(function () {
  var A = window.Admin;
  var T = A.T;
  var el = A.el;
  var titleOf = A.titleOf;
  var shortDate = A.shortDate;

  var table = document.getElementById("albums-table");
  if (table) {
    if (new URLSearchParams(location.search).get("deleted") !== null) {
      A.show("notice", T.admin_deleted);
      history.replaceState(null, "", location.pathname);
    }

    A.ready.then(function () {
      return A.api("GET", "/admin/albums");
    }).then(function (res) {
      if (!res.ok) return A.show("error", A.messageOf(res));
      if (!res.data.length) {
        document.getElementById("albums-empty").hidden = false;
        return;
      }

      var body = table.querySelector("tbody");
      res.data.forEach(function (album) {
        var editUrl = A.base + "/admin/albums/" + album.id;
        var row = el("tr");

        var thumb = el("td", { "class": "col-thumb" });
        if (album.cover) thumb.appendChild(el("img", { src: album.cover, alt: "" }));
        row.appendChild(thumb);

        var title = el("td");
        title.appendChild(el("a", { href: editUrl }, titleOf(album)));
        row.appendChild(title);

        var state = album.is_published ? "published" : "draft";
        var status = el("td");
        status.appendChild(el("span", { "class": "status status-" + state }, T["admin_status_" + state]));
        row.appendChild(status);

        row.appendChild(el("td", {}, String(album.photo_count)));

        var actions = el("td", { "class": "col-actions" });
        actions.appendChild(el("a", { href: editUrl }, T.admin_edit));
        row.appendChild(actions);

        body.appendChild(row);
      });
      table.hidden = false;
    });
  }
})();
