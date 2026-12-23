/*
 Media Consumption Log, Copyright (C) 2014-2026 Andreas Giemza <andreas@giemza.net>
 GPLv2 or later, see license.txt
 */

// Block editor: field mcl_number in the summary of the post (sidebar), always visible
(() => {
    const {createElement, useEffect, useRef} = wp.element;
    const {useSelect, useDispatch} = wp.data;

    const MclNumber = () => {
        const value = useSelect((select) => (select('core/editor').getEditedPostAttribute('meta') || {}).mcl_number, []);
        const {editPost} = useDispatch('core/editor');
        const {createWarningNotice, removeNotice} = useDispatch('core/notices');
        const saving = useSelect((select) => select('core/editor').isSavingPost() && !select('core/editor').isAutosavingPost(), []);
        const unclear = useSelect((select) => {
            const editor = select('core/editor');

            return editor.isCurrentPostPublished() && !value
                && (editor.getEditedPostAttribute('categories') || []).some((id) => mclEditor.categories.includes(id));
        }, [value]);
        const wasSaving = useRef(false);

        // Hint after saving, when the number is not clear from the title
        useEffect(() => {
            if (wasSaving.current && !saving) {
                if (unclear) {
                    createWarningNotice(mclEditor.unclear, {id: 'mcl-number'});
                } else {
                    removeNotice('mcl-number');
                }
            }

            wasSaving.current = saving;
        }, [saving, unclear]);

        return createElement(wp.editor.PluginPostStatusInfo, null,
            createElement('div', {style: {width: '100%'}},
                createElement(wp.components.TextControl, {
                    label: 'mcl_number',
                    help: mclEditor.help,
                    type: 'number',
                    min: 0,
                    step: 1,
                    value: value || '',
                    onChange: (number) => editPost({meta: {mcl_number: number}}),
                    __next40pxDefaultSize: true,
                    __nextHasNoMarginBottom: true
                })
            )
        );
    };

    wp.plugins.registerPlugin('mcl-number', {render: MclNumber});
})();
