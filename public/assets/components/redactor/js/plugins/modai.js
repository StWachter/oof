(function($R)
{
    $R.add('plugin', 'modai', {
        translations: {
            en: {
                "edit-with-ai": "Edit with AI",
                "open-in-assistant": "Open selection in Assistant",
                "modai-not-available": "The AI assistant does not seem to be available. Please check your setup. Note that the assistant may only work on resources at the moment, and not in the Redactor Configurator"
            }
        },
        init: function(app)
        {
            this.app = app;
            this.opts = app.opts;
            this.lang = app.lang;
            this.block = app.block;
            this.toolbar = app.toolbar;
            this.editor = app.editor;
            this.selection = app.selection;
        },
        // public
        start: function()
        {
            var $button = this.toolbar.addButton('modai', { title: this.lang.get('ai') });
            $button.setTitle(this.lang.get('edit-with-ai'));
            $button.setApi('plugin.modai.open');

            var dropdown = {};
            if (this.opts.modaiPrompts && Array.isArray(this.opts.modaiPrompts) && this.opts.modaiPrompts.length > 0) {
                dropdown.edit = {
                    title: this.lang.get('open-in-assistant'),
                    api: 'plugin.modai.open'
                }

                this.opts.modaiPrompts.forEach((item, index) => {
                    dropdown[`item${index}`] = {
                        title: item.label,
                        api: 'plugin.modai.openContextual',
                        args: item.prompt
                    };
                });

                $button.setDropdown(dropdown);
            }
        },
        open: function()
        {
            this.selection.save();
            const context = this.selection.getHtml() || this.app.source.getCode();


            if (typeof modAI === 'undefined' || !modAI.ui) {
                window.alert(this.lang.get('modai-not-available'));
                return;
            }

            return modAI.ui.localChat({
                namespace: 'redactor.modai',
                field: 'redactor-' + this.app.uuid,
                key: 'redactor-' + this.app.uuid,
                resource: (MODx.request.a.toLowerCase() === 'resource/update') ? MODx.request.id : undefined,
                availableTypes: ['text', 'image'],
                context: context,
                // customCSS: editor.contentCSS,
                textActions: {
                    insert: (msg, modal) => {
                        this.selection.restore();
                        this.app.insertion.insertHtml(msg.content);
                        modal.api.closeModal();
                    }
                },
                imageActions: {
                    copy: false,
                    insert: (msg, modal) => {
                        this.app.insertion.insertHtml(`<img src="${msg.ctx.fullUrl}" />`);
                        modal.api.closeModal();
                    }
                }
            });
        },
        openContextual: function(prompt)
        {
            this.app.plugin.modai.open().api.sendMessage(prompt, true);
        },

    });
})(Redactor);
