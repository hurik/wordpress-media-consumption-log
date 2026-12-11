/*
 Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
 
 This program is free software; you can redistribute it and/or modify
 it under the terms of the GNU General Public License as published by
 the Free Software Foundation; either version 2 of the License, or
 (at your option) any later version.
 
 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU General Public License for more details.
 
 You should have received a copy of the GNU General Public License along
 with this program; if not, write to the Free Software Foundation, Inc.,
 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301 USA.
 */

jQuery(function ($) {
    $(this).scrollTop(0);

    function stopLoading(response) {
        alert(response);
        $("#mcl_loading").removeClass("mcl_css_loading");
    }

    // AJAX request with nonce, reloads the page when no callback is given
    function request(data, done) {
        $("#mcl_loading").addClass("mcl_css_loading");
        data.nonce = mcl_js_strings.nonce;

        $.post(ajaxurl, data, done || function () {
            location.reload();
        }).fail(function (xhr) {
            stopLoading(xhr.responseText);
        });
    }

    $(".mcl_css_quick_post").on("click", function () {
        request({
            'action': 'mcl_quick_post_next',
            'title': $(this).attr("headline"),
            'tag_id': $(this).attr("tag-id"),
            'cat_id': $(this).attr("cat-id")
        });
    });

    $(".mcl_quick_post_new_entry").on("click", function () {
        var title = $("#" + this.id + "-titel"), text = $("#" + this.id + "-text"), tag = $("#" + this.id + "-tag");

        if (!title.val()) {
            alert(mcl_js_strings.title_empty_error);
            return;
        }

        request({
            'action': 'mcl_quick_post_new',
            'title': encodeURIComponent(title.val()),
            'cat_id': this.id,
            'text': encodeURIComponent(text.val()),
            'tag': encodeURIComponent(tag.val())
        }, function () {
            title.add(text).add(tag).val("");
            location.reload();
        });
    });

    $(".mcl_css_complete").on("click", function () {
        request({
            'action': 'mcl_complete',
            'tag_id': $(this).attr("tag-id"),
            'cat_id': $(this).attr("cat-id"),
            'complete': $(this).attr("set-to")
        });
    });

    $(".mcl_css_rebuild_data").on("click", function () {
        request({
            'action': 'mcl_rebuild_data'
        }, stopLoading);
    });

    $(".mcl_css_rename_serial").on("click", function () {
        request({
            'action': 'mcl_rename_serial',
            'current_name': $("#mcl_rename_serial_current_name").val(),
            'new_name': $("#mcl_rename_serial_new_name").val()
        }, stopLoading);
    });
});
