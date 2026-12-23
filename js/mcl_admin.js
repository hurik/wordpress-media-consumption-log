/*
 Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
 GPLv2 or later, see license.txt
 */

// Buttons of the admin pages, the AJAX actions answer with JSON ({success, data})
(() => {
    // After an action the page is loaded again, it starts at the top
    history.scrollRestoration = 'manual';
    window.scrollTo(0, 0);

    const loading = document.getElementById('mcl_loading');
    const setLoading = (active) => loading && loading.classList.toggle('mcl_css_loading', active);

    // Sends an action with the nonce, done() gets the data of the answer, errors are shown
    const request = async (data, done) => {
        let json = null;
        let error = '';

        setLoading(true);

        try {
            const response = await fetch(ajaxurl, {method: 'POST', body: new URLSearchParams({...data, nonce: mclAdmin.nonce})});

            json = await response.json().catch(() => null);
            error = `${response.status} ${response.statusText}`;
        } catch (exception) {
            error = exception.message;
        }

        if (json && json.success) {
            done(json.data);
            return;
        }

        setLoading(false);
        alert(json && json.data ? json.data : error);
    };

    // Without the anchor of the navigation, the page starts at the top again
    const reload = () => {
        history.replaceState(null, '', location.pathname + location.search);
        location.reload();
    };

    const handlers = {
        // Quick Post: next post of a serial
        mcl_css_quick_post: (button) => request({
                action: 'mcl_quick_post_next',
                title: button.dataset.title,
                tag_id: button.dataset.tag,
                cat_id: button.dataset.cat
            }, reload),

        // Quick Post: form of a category
        mcl_css_publish: (button) => {
            const form = button.closest('.mcl_css_quick_post_new');
            const field = (name) => form.querySelector(`[name="${name}"]`);

            if (!field('title').value.trim()) {
                alert(mclAdmin.titleEmpty);
                return;
            }

            request({
                action: 'mcl_quick_post_new',
                cat_id: form.dataset.cat,
                title: field('title').value,
                text: field('text').value,
                tag: field('tag') ? field('tag').value : ''
            }, (message) => {
                // mcl_number not clear from the title
                if (message) {
                    alert(message);
                }

                reload();
            });
        },

        // Serials Status: running, complete or abandoned
        mcl_css_complete: (button) => request({
                action: 'mcl_complete',
                tag_id: button.dataset.tag,
                cat_id: button.dataset.cat,
                complete: button.dataset.status
            }, reload),

        // Settings, Tools: the measurements of the rebuild are shown below the button
        mcl_css_rebuild_data: () => request({action: 'mcl_rebuild_data'}, (html) => {
                document.getElementById('mcl_rebuild_result').innerHTML = html;
                setLoading(false);
            }),

        // Settings, Post check: repair all posts of a group
        mcl_css_repair_posts: (button) => {
            if (confirm(mclAdmin.repairConfirm)) {
                request({action: 'mcl_repair_posts', group: button.dataset.group}, (message) => {
                    alert(message);
                    reload();
                });
            }
        },

        // Settings, Post check: mcl_number of one post, the button is replaced by the result
        mcl_css_fix_mcl_number: (button) => request({action: 'mcl_fix_mcl_number', group: button.dataset.group, post_id: button.dataset.post}, (message) => {
                const icon = document.createElement('span');

                icon.className = 'dashicons dashicons-yes';
                button.parentElement.replaceChildren(icon, ` ${message}`);
                setLoading(false);
            })
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        const handler = button && Object.keys(handlers).find((name) => button.classList.contains(name));

        if (handler) {
            handlers[handler](button);
        }
    });

    // Settings, Half steps: the serial select only shows the tags of the chosen category
    const category = document.getElementById('mcl_half_steps_cat');

    if (category) {
        category.addEventListener('change', () => {
            const serial = document.getElementById('mcl_half_steps_tag');

            serial.value = '';
            serial.querySelectorAll('option[data-cats]').forEach((option) => {
                option.hidden = option.disabled = category.value !== '' && !option.dataset.cats.split(',').includes(category.value);
            });
        });
    }
})();
