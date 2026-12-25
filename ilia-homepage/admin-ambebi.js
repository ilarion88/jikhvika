/* Admin: Ambebi. Needs admin.js first.
     /admin/ambebi        list (#posts-table)
     /admin/ambebi/new    new story (#post-form without data-id)
     /admin/ambebi/{id}   edit story: texts, publishing, cover, photos */
(function () {
  var A = window.Admin;
  var T = A.T;
  var el = A.el;

  /* "2026-12-25 14:30:00" -> "25.12.2026 14:30" */
  function shortDate(value) {
    var m = /^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})/.exec(value || "");
    return m ? m[3] + "." + m[2] + "." + m[1] + " " + m[4] + ":" + m[5] : "";
  }

  function titleOf(item) {
    var first = document.documentElement.lang === "en" ? item.title_en : item.title_ka;
    return first || item.title_ka || item.title_en || T.admin_untitled;
  }

  /* --- List --- */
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

  /* --- New / edit --- */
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

  /* "Deleted." after deleting from an edit page */
  if (table && new URLSearchParams(location.search).get("deleted") !== null) {
    A.show("notice", T.admin_deleted);
    history.replaceState(null, "", location.pathname);
  }
})();
