(function($R)
{
    $R.add('plugin', 'image_float_margin_fix', {
        init: function(app)
        {
            this.app = app;
            this.opts = app.opts;
        },

        onimage: {
            changed: function(image)
            {
                this._fixImageMargins(image);
            },
            inserted: function(image)
            {
                this._fixImageMargins(image);
            }
        },

        _fixImageMargins: function(image)
        {
            var $element = image.$element;
            var $figure = $element.closest('figure');
            var $target = $figure.length ? $figure : $element;
            
            // Check if element has float styling
            var float = $target.css('float');
            var currentMarginLeft = $target.css('margin-left');
            var currentMarginRight = $target.css('margin-right');
            
            // Only fix if we have a valid imageFloatMargin setting and the element is floated
            if (!this.opts.imageFloatMargin || (float !== 'left' && float !== 'right')) {
                return;
            }

            if (float === 'left') {
                // Left float should only have right margin (where text flows)
                // Check if both margins are currently set to the same value (indicating the bug)
                if (currentMarginLeft === currentMarginRight && currentMarginLeft !== '0px') {
                    $target.css({
                        'margin-left': '',
                        'margin-right': this.opts.imageFloatMargin
                    });
                }
            } else if (float === 'right') {
                // Right float should only have left margin (where text flows)
                // Check if both margins are currently set to the same value (indicating the bug)
                if (currentMarginLeft === currentMarginRight && currentMarginRight !== '0px') {
                    $target.css({
                        'margin-left': this.opts.imageFloatMargin,
                        'margin-right': ''
                    });
                }
            }
        }
    });
})(Redactor);
