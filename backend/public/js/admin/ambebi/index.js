/* Admin: list of Ambebi (/admin/ambebi): title, status, date, photo count, edit link.
   Needs js/admin/admin.js (loaded by the admin layout). */
(function () {
  var A = window.Admin;
  var T = A.T;
  var el = A.el;
  var titleOf = A.titleOf;
  var shortDate = A.shortDate;

  var table = document.getElementById("posts-table");
  if (table) {
    A.ready.then(function () {
      return A.api("GET", "/admin/ambebi");
    }).then(function (res) {
      if (!res.ok) return A.show("error", A.messageOf(res));
      if (!res.data.length) {
        document.getElementById("posts-empty").hidden = false;
        return;
      }

      var body = table.querySelector("tbody");
      res.data.forEach(function (post) {
        var editUrl = A.base + "/admin/ambebi/" + post.id;
        var row = el("tr");

        var thumb = el("td", { "class": "col-thumb" });
        if (post.cover) thumb.appendChild(el("img", { src: post.cover, alt: "" }));
        row.appendChild(thumb);

        var title = el("td");
        title.appendChild(el("a", { href: editUrl }, titleOf(post)));
        row.appendChild(title);

        var status = el("td");
        status.appendChild(el("span", { "class": "status status-" + post.status }, T["admin_status_" + post.status]));
        row.appendChild(status);
        row.appendChild(el("td", {}, shortDate(post.published_at)));
        row.appendChild(el("td", {}, String(post.photo_count)));

        var actions = el("td", { "class": "col-actions" });
        actions.appendChild(el("a", { href: editUrl }, T.admin_edit));
        row.appendChild(actions);

        body.appendChild(row);
      });
      table.hidden = false;
    });
  }

  /* "Deleted." after deleting from an edit page */
  if (table && new URLSearchParams(location.search).get("deleted") !== null) {
    A.show("notice", T.admin_deleted);
    history.replaceState(null, "", location.pathname);
  }
})();
