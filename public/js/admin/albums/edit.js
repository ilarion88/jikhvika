/* Admin: new album (/admin/albums/new) or edit one (/admin/albums/{id}): texts, publishing, photos, cover.
   Needs js/admin/admin.js (loaded by the admin layout). */
(function () {
  var A = window.Admin;
  var T = A.T;
  var el = A.el;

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
