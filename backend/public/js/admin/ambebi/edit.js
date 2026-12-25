/* Admin: new story (/admin/ambebi/new) or edit one (/admin/ambebi/{id}): texts, publishing, cover, photos.
   Needs js/admin/admin.js (loaded by the admin layout). */
(function () {
  var A = window.Admin;
  var T = A.T;
  var el = A.el;

  var form = document.getElementById("post-form");
  if (form) {
    var id = form.getAttribute("data-id");
    var fields = ["title_ka", "title_en", "body_ka", "body_en", "published_at"];
    var published = document.getElementById("is_published");

    if (new URLSearchParams(location.search).get("created") !== null) {
      A.show("notice", T.admin_created);
      history.replaceState(null, "", location.pathname);
    }

    var fillForm = function (post) {
      fields.forEach(function (name) { form.elements[name].value = post[name] || ""; });
      published.checked = !!post.is_published;
      var view = document.getElementById("view-link");
      view.href = A.base + "/ambebi/" + post.id;
      view.hidden = !post.is_published;
    };

    A.ready.then(function () {
      if (!id) {
        document.getElementById("save-first").hidden = false;
        document.getElementById("title_" + document.documentElement.lang).focus();
        return;
      }

      return A.api("GET", "/admin/ambebi/" + id).then(function (res) {
        if (!res.ok) {
          form.hidden = true;
          return A.show("error", res.status === 404 ? T.admin_not_found : A.messageOf(res));
        }
        fillForm(res.data);
        setUpCover(res.data.cover);
        setUpPhotos(res.data.photos);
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

      A.api(id ? "PUT" : "POST", "/admin/ambebi" + (id ? "/" + id : ""), data).then(function (res) {
        A.busy(button, false);
        if (!res.ok) {
          A.show("error", A.messageOf(res));
          if (res.errors) for (var field in res.errors) { if (form.elements[field]) form.elements[field].focus(); break; }
          return;
        }
        if (!id) {
          /* New story saved: continue on its edit page, where photos can be added */
          location.replace(A.base + "/admin/ambebi/" + res.data.id + "?created");
          return;
        }
        fillForm(res.data);
        A.show("notice", T.admin_saved);
      });
    });

    /* Cover photo: upload replaces the old one */
    var setUpCover = function (cover) {
      var section = document.getElementById("cover-section");
      var preview = document.getElementById("cover-preview");
      var input = document.getElementById("cover-input");
      var remove = document.getElementById("remove-cover");

      var showCover = function (c) {
        preview.textContent = "";
        if (c) {
          var link = el("a", { href: c.url, target: "_blank", rel: "noopener" });
          link.appendChild(el("img", { "class": "frame cover-preview", src: c.thumb, alt: "" }));
          preview.appendChild(link);
        }
        remove.hidden = !c;
      };

      showCover(cover);
      section.hidden = false;

      input.addEventListener("change", function () {
        if (!input.files.length) return;
        var progress = document.getElementById("cover-progress");
        A.uploadAll("/admin/ambebi/" + id + "/cover", input.files, progress, showCover).then(function () {
          input.value = "";
        });
      });

      remove.addEventListener("click", function () {
        if (!confirm(T.admin_confirm_cover)) return;
        A.api("DELETE", "/admin/ambebi/" + id + "/cover").then(function (res) {
          if (!res.ok) return A.show("error", A.messageOf(res));
          showCover(null);
          A.show("notice", T.admin_deleted);
        });
      });
    };

    /* More photos, with captions */
    var setUpPhotos = function (photos) {
      var path = "/admin/ambebi/" + id + "/photos";
      var grid = A.photoGrid({ grid: document.getElementById("photos-grid"), path: path });
      var input = document.getElementById("photos-input");

      photos.forEach(grid.add);
      document.getElementById("photos-section").hidden = false;

      input.addEventListener("change", function () {
        if (!input.files.length) return;
        input.disabled = true;
        A.uploadAll(path, input.files, document.getElementById("photos-progress"), grid.add).then(function () {
          input.value = "";
          input.disabled = false;
        });
      });
    };

    document.getElementById("delete-post").addEventListener("click", function () {
      if (!confirm(T.admin_confirm_post)) return;
      var button = this;
      A.busy(button, true);
      A.api("DELETE", "/admin/ambebi/" + id).then(function (res) {
        if (res.ok) return location.replace(A.base + "/admin/ambebi?deleted");
        A.busy(button, false);
        A.show("error", A.messageOf(res));
      });
    });
  }
})();
