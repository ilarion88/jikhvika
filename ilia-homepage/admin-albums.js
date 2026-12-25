/* Admin: albums. Needs admin.js first.
     /admin/albums        list (#albums-table)
     /admin/albums/new    new album (#album-form without data-id)
     /admin/albums/{id}   edit album: texts, publishing, photos, cover */
(function () {
  var A = window.Admin;
  var T = A.T;
  var el = A.el;

  function titleOf(item) {
    var first = document.documentElement.lang === "en" ? item.title_en : item.title_ka;
    return first || item.title_ka || item.title_en || T.admin_untitled;
  }

  /* --- List --- */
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

  /* --- New / edit --- */
  var form = document.getElementById("album-form");
  if (form) {
    var id = form.getAttribute("data-id");
    var fields = ["title_ka", "title_en", "place_ka", "place_en"];
    var published = document.getElementById("is_published");

    if (new URLSearchParams(location.search).get("created") !== null) {
      A.show("notice", T.admin_created);
      history.replaceState(null, "", location.pathname);
    }

    var fillForm = function (album) {
      fields.forEach(function (name) { form.elements[name].value = album[name] || ""; });
      published.checked = !!album.is_published;
      var view = document.getElementById("view-link");
      view.href = A.base + "/albums/" + album.id;
      /* The album shows on the site only when published and with photos */
      view.hidden = !album.is_published || !album.photos.length;
    };

    A.ready.then(function () {
      if (!id) {
        document.getElementById("save-first").hidden = false;
        document.getElementById("title_" + document.documentElement.lang).focus();
        return;
      }

      return A.api("GET", "/admin/albums/" + id).then(function (res) {
        if (!res.ok) {
          form.hidden = true;
          return A.show("error", res.status === 404 ? T.admin_not_found : A.messageOf(res));
        }
        fillForm(res.data);
        setUpPhotos(res.data);
        document.getElementById("delete-section").hidden = false;
      });
    });

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var button = form.querySelector("button[type=submit]");
      var data = { is_published: published.checked };
      fields.forEach(function (name) { data[name] = form.elements[name].value; });

      A.show("error", "");
      A.show("notice", "");
      A.busy(button, true);

      A.api(id ? "PUT" : "POST", "/admin/albums" + (id ? "/" + id : ""), data).then(function (res) {
        A.busy(button, false);
        if (!res.ok) {
          A.show("error", A.messageOf(res));
          if (res.errors) for (var field in res.errors) { if (form.elements[field]) form.elements[field].focus(); break; }
          return;
        }
        if (!id) {
          /* New album saved: continue on its edit page, where photos can be added */
          location.replace(A.base + "/admin/albums/" + res.data.id + "?created");
          return;
        }
        fillForm(res.data);
        A.show("notice", T.admin_saved);
      });
    });

    /* Photos, with captions and "Make cover" */
    var setUpPhotos = function (album) {
      var path = "/admin/albums/" + id + "/photos";
      var input = document.getElementById("photos-input");
      var grid = A.photoGrid({
        grid: document.getElementById("photos-grid"),
        path: path,
        cover: {
          id: album.cover_photo_id,
          set: function (photoId) {
            return A.api("PUT", "/admin/albums/" + id + "/cover", { photo_id: photoId }).then(function (res) {
              if (!res.ok) A.show("error", A.messageOf(res));
              else A.show("notice", T.admin_saved);
              return res.ok;
            });
          }
        }
      });

      album.photos.forEach(grid.add);
      document.getElementById("photos-section").hidden = false;

      input.addEventListener("change", function () {
        if (!input.files.length) return;
        input.disabled = true;
        A.uploadAll(path, input.files, document.getElementById("photos-progress"), grid.add).then(function () {
          input.value = "";
          input.disabled = false;
          /* The first photos can make the album visible: update "View on the site" */
          document.getElementById("view-link").hidden = !published.checked;
        });
      });
    };

    document.getElementById("delete-album").addEventListener("click", function () {
      if (!confirm(T.admin_confirm_album)) return;
      var button = this;
      A.busy(button, true);
      A.api("DELETE", "/admin/albums/" + id).then(function (res) {
        if (res.ok) return location.replace(A.base + "/admin/albums?deleted");
        A.busy(button, false);
        A.show("error", A.messageOf(res));
      });
    });
  }
})();
