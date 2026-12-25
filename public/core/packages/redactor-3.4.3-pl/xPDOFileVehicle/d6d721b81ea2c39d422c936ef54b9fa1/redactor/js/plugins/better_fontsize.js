(function($R)
{
    $R.add('plugin', 'better_fontsize', {
        translations: {
            en: {
                "size": "Size",
                "remove-size":  "Remove Font Size"
            }
        },
        init: function(app)
        {
            this.app = app;
            this.lang = app.lang;
            this.inline = app.inline;
            this.toolbar = app.toolbar;
            this.opts = app.opts;

            // Default sizes (same as original fontsize plugin) - pixel-only for backward compatibility
            this.sizes = [10, 11, 12, 14, 16, 18, 20, 24, 28, 30];
            
            // Override with custom sizes if provided in options
            if (this.opts.fontSizes && Array.isArray(this.opts.fontSizes) && this.opts.fontSizes.length > 0) {
                this.sizes = this.opts.fontSizes;
            }
        },
        // public
        start: function()
        {
            var dropdown = {};
			for (var i = 0; i < this.sizes.length; i++)
			{
    			var size = this.sizes[i];
    			var displaySize = size;
    			var cssSize = size;
    			
    			// If it's a plain number, treat it as pixels for backward compatibility
    			if (typeof size === 'number' || /^\d+$/.test(size)) {
    			    displaySize = size + 'px';
    			    cssSize = size + 'px';
    			}
    			
				dropdown[i] = {
    				title: displaySize,
    				api: 'plugin.better_fontsize.set',
    				args: cssSize
                };
			}

			dropdown.remove = {
    			title: this.lang.get('remove-size'),
    			api: 'plugin.better_fontsize.remove'
            };

            var $button = this.toolbar.addButton('fontsize', { title: this.lang.get('size') });
            $button.setIcon('<i class="re-icon-fontsize"></i>');
			$button.setDropdown(dropdown);
        },
        set: function(size)
		{
    		var args = {
        	    tag: 'span',
        	    style: { 'font-size': size },
        	    type: 'toggle'
    		};

			this.inline.format(args);
		},
		remove: function()
		{
			this.inline.remove({ style: 'font-size' });
		}
    });
})(Redactor);
