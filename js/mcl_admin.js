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

jQuery(($) => {
    $(window).scrollTop(0);

    const loading = $("#mcl_loading");

    const stopLoading = (response) => {
        alert(response);
        loading.removeClass("mcl_css_loading");
    };

    // AJAX request with nonce, reloads the page when no callback is given
    const request = (data, done = () => location.reload()) => {
        loading.addClass("mcl_css_loading");

        $.post(ajaxurl, {...data, nonce: mcl_js_strings.nonce}, done)
                .fail((xhr) => stopLoading(xhr.responseText));
    };

    // The handlers use "this", so no arrow functions
    $(".mcl_css_quick_post").on("click", function () {
        request({
            action: "mcl_quick_post_next",
            title: $(this).attr("headline"),
            tag_id: $(this).attr("tag-id"),
            cat_id: $(this).attr("cat-id")
        });
    });

    $(".mcl_quick_post_new_entry").on("click", function () {
        const title = $(`#${this.id}-title`);
        const text = $(`#${this.id}-text`);
        const tag = $(`#${this.id}-tag`);

        if (!title.val()) {
            alert(mcl_js_strings.title_empty_error);
            return;
        }

        request({
            action: "mcl_quick_post_new",
            title: encodeURIComponent(title.val()),
            cat_id: this.id,
            text: encodeURIComponent(text.val()),
            tag: encodeURIComponent(tag.val())
        }, () => {
            title.add(text).add(tag).val("");
            location.reload();
        });
    });

    $(".mcl_css_complete").on("click", function () {
        request({
            action: "mcl_complete",
            tag_id: $(this).attr("tag-id"),
            cat_id: $(this).attr("cat-id"),
            complete: $(this).attr("set-to")
        });
    });

    // The answer are the measurements of the rebuild (templates/settings-rebuild-result.php), shown below the button
    $(".mcl_css_rebuild_data").on("click", () => request({action: "mcl_rebuild_data"}, (response) => {
            $("#mcl_rebuild_result").html(response);
            loading.removeClass("mcl_css_loading");
        }));

    // Repair all posts of one group in "Post check", then show the result and load the page again
    $(".mcl_css_repair_posts").on("click", function () {
        if (confirm(mcl_js_strings.repair_posts_confirm)) {
            request({action: "mcl_repair_posts", group: $(this).attr("group")}, (response) => {
                alert(response);
                location.reload();
            });
        }
    });

    // Set the mcl_number of one post in "To check", the button is replaced by the result
    $(".mcl_css_fix_mcl_number").on("click", function () {
        const button = $(this);

        request({action: "mcl_fix_mcl_number", group: button.attr("group"), post_id: button.attr("post-id")}, (response) => {
            button.closest("td").html(`<span class="dashicons dashicons-yes"></span> ${$("<span>").text(response).html()}`);
            loading.removeClass("mcl_css_loading");
        });
    });

    // Tab "Half steps": the serial select only shows the tags of the chosen category
    $("#mcl_half_steps_cat").on("change", function () {
        const cat = $(this).val();

        $("#mcl_half_steps_tag").val("").find("option[data-cats]").each(function () {
            const other = cat !== "" && !$(this).data("cats").toString().split(",").includes(cat);

            $(this).prop({hidden: other, disabled: other});
        });
    });
});
