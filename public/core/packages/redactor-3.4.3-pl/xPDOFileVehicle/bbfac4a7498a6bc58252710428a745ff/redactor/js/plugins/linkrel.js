(function($R)
{
    $R.add('plugin', 'linkrel', {
        translations: {
            en: {
                'link_rel': 'Link Options',
                'nofollow': 'Prevent Follow',
                'noopener': 'Prevent Opener',
                'noreferrer': 'Prevent Referrer'
            }
        },
        init: function(app)
        {
            this.app = app;
            this.lang = app.lang;
            this.opts = app.opts;
        },

        // messages
        onmodal: {
            link: {
                open: function($modal)
                {
                    this.buildModal($modal)
                }
            }
        },
        onlink: {
            inserted: function(link) {
                var elem = link.first();
                if (!this._modal) {
                    return;
                }

                // Use setTimeout to ensure the link is fully created before we modify it
                setTimeout(function() {
                    this.updateRelAttributes(elem);
                }.bind(this), 0);
            },
            changed: function(links)
            {
                var target = links[0];
                if (!target) {
                    return;
                }

                // Use setTimeout to ensure the link is fully updated before we modify it
                setTimeout(function() {
                    this.updateRelAttributes(target);
                }.bind(this), 0);
            }
        },

        // private
        buildModal: function($modal)
        {
            this._modal = $modal;
            var current = this._getCurrent();
            var beforeElem = $modal.$modalBody.find('.form-item').last();
            var elem = $R.dom('<div>');

            elem.addClass('form-item');
            elem.addClass('form-item-rel');
            
            var label = $R.dom('<label>').text(this.lang.get('link_rel'));
            elem.append(label);

            // Create checkbox container
            var checkboxContainer = $R.dom('<div>').addClass('link-rel-checkboxes');
            
            // Define the rel attributes we support
            var relAttributes = [
                { value: 'nofollow', label: this.lang.get('nofollow') },
                { value: 'noopener', label: this.lang.get('noopener') },
                { value: 'noreferrer', label: this.lang.get('noreferrer') }
            ];


            var self = this; // Store reference outside forEach
            relAttributes.forEach(function(attr) {
                var checkboxWrapper = $R.dom('<div>').addClass('checkbox-wrapper');
                var checkbox = $R.dom('<input>')
                    .attr('type', 'checkbox')
                    .attr('id', 'modal-link-rel-' + attr.value)
                    .attr('data-rel', attr.value)
                    .addClass('link-rel-checkbox');
                
                var checkboxLabel = $R.dom('<label>')
                    .attr('for', 'modal-link-rel-' + attr.value)
                    .text(attr.label)
                    .addClass('link-rel-label');

                // Check if this rel attribute is currently present
                if (current.indexOf(attr.value) !== -1) {
                    checkbox.attr('checked', 'checked');
                }

                // Add change event listener to update rel attributes when checkbox is clicked
                checkbox.on('change', function() {
                    if (self.app && self.app.module && self.app.module.link && self.app.module.link.$link) {
                        var targetElem = self.app.module.link.$link.first();
                        // Use setTimeout to ensure any pending link updates are complete
                        setTimeout(function() {
                            self.updateRelAttributes(targetElem);
                        }, 0);
                    }
                });

                checkboxWrapper.append(checkbox);
                checkboxWrapper.append(checkboxLabel);
                checkboxContainer.append(checkboxWrapper);
            });

            elem.append(checkboxContainer);
            beforeElem.after(elem);
        },

        updateRelAttributes: function(target) {
            if (!this._modal) {
                return;
            }

            var relValues = [];
            
            // Get checked checkboxes
            this._modal.find('input[type="checkbox"][data-rel]').each(function(checkbox, index) {
                if (checkbox.checked) {
                    relValues.push(checkbox.getAttribute('data-rel'));
                }
            });

            // Update the rel attribute using native DOM methods
            var targetElement = target.get ? target.get(0) : target;
            
            if (relValues.length > 0) {
                var relString = relValues.join(' ');
                targetElement.setAttribute('rel', relString);
            } else {
                targetElement.removeAttribute('rel');
            }
        },

        _getCurrent: function() {
            var current = [];

            if (this.app.module.link && this.app.module.link.$link) {
                var targetElem = this.app.module.link.$link.first();
                var targetElement = targetElem.get ? targetElem.get(0) : targetElem;
                var currentRel = targetElement.getAttribute('rel') || '';
                
                if (currentRel) {
                    current = currentRel.split(' ').filter(function(val) {
                        return val.trim() !== '';
                    });
                }
            }

            return current;
        }
    });
})(Redactor);