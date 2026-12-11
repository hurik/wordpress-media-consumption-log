/*
 Copyright (C) 2014-2025 Andreas Giemza <andreas@giemza.net>
 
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

    // Every AJAX request of the plugin sends the nonce
    $.ajaxPrefilter(function (options) {
        if (options.url === ajaxurl && (typeof options.data === "string" || !options.data)) {
            options.data = (options.data ? options.data + "&" : "") + "nonce=" + encodeURIComponent(mcl_js_strings.nonce);
        }
    });

    // Show the error (e.g. expired nonce) and remove the loading overlay
    $(document).ajaxError(function (event, xhr) {
        alert(xhr.responseText);
        $("#mcl_loading").removeClass("mcl_css_loading");
    });

    $(".mcl_css_quick_post").on("click", function () {
        $("#mcl_loading").addClass("mcl_css_loading");

        var data = {
            'action': 'mcl_quick_post_next',
            'title': $(this).attr("headline"),
            'tag_id': $(this).attr("tag-id"),
            'cat_id': $(this).attr("cat-id")
        };

        $.post(ajaxurl, data, function () {
            location.reload();
        });
    });

    $(".mcl_quick_post_new_entry").on("click", function (e) {
        if (!$("#" + e.currentTarget.id + "-titel").val()) {
            alert(mcl_js_strings.title_empty_error);
            return;
        }

        $("#mcl_loading").addClass("mcl_css_loading");

        var data = {
            'action': 'mcl_quick_post_new',
            'title': encodeURIComponent($("#" + e.currentTarget.id + "-titel").val()),
            'cat_id': e.currentTarget.id,
            'text': encodeURIComponent($("#" + e.currentTarget.id + "-text").val()),
            'tag': encodeURIComponent($("#" + e.currentTarget.id + "-tag").val())
        };

        $.post(ajaxurl, data, function () {
            $("#" + e.currentTarget.id + "-titel").val("");
            $("#" + e.currentTarget.id + "-text").val("");
            $("#" + e.currentTarget.id + "-tag").val("");
            location.reload();
        });
    });

    $(".mcl_css_complete").on("click", function () {
        $("#mcl_loading").addClass("mcl_css_loading");

        var data = {
            'action': 'mcl_complete',
            'tag_id': $(this).attr("tag-id"),
            'cat_id': $(this).attr("cat-id"),
            'complete': $(this).attr("set-to")
        };

        $.post(ajaxurl, data, function () {
            location.reload();
        });
    });

    $(".mcl_css_rebuild_data").on("click", function () {
        $("#mcl_loading").addClass("mcl_css_loading");

        var data = {
            'action': 'mcl_rebuild_data'
        };

        $.post(ajaxurl, data, function (response) {
            alert(response);
            $("#mcl_loading").removeClass("mcl_css_loading");
        });
    });

    $(".mcl_css_rename_serial").on("click", function () {
        $("#mcl_loading").addClass("mcl_css_loading");

        var data = {
            'action': 'mcl_rename_serial',
            'current_name': $("#mcl_rename_serial_current_name").val(),
            'new_name': $("#mcl_rename_serial_new_name").val()
        };

        $.post(ajaxurl, data, function (response) {
            alert(response);
            $("#mcl_loading").removeClass("mcl_css_loading");
        });
    });
});
