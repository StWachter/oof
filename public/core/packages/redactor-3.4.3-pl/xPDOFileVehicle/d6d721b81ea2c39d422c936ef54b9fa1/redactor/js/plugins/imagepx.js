(function($R)
{
    $R.add('plugin', 'imagepx', {
        translations: {
            en: {
                'image_width': 'Width',
                'image_height': 'Height',
                'image_width_placeholder': 'e.g. 300',
                'image_height_placeholder': 'e.g. 200'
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
            imageedit: {
                open: function($modal)
                {
                    this.buildModal($modal)
                }
            }
        },
        onimage: {
            changed: function(image)
            {
                if (this._modal) {
                    var widthInput = this._modal.find('#modal-image-width').get(0);
                    var heightInput = this._modal.find('#modal-image-height').get(0);

                    if (!widthInput || !heightInput) {
                        return;
                    }

                    // Apply width and height to the image element (matching Redactor core behavior)
                    var width = widthInput.value.trim();
                    var height = heightInput.value.trim();

                    if (width) {
                        // Set HTML attributes (primary method used by Redactor core)
                        image.$element.attr('width', width);
                        // Also set CSS for immediate visual feedback
                        image.$element.css('width', width + 'px');
                        image.$element.css('max-width', width + 'px');
                    } else {
                        image.$element.removeAttr('width');
                        image.$element.css('width', '');
                        image.$element.css('max-width', '');
                    }

                    if (height) {
                        // Set HTML attributes (primary method used by Redactor core)
                        image.$element.attr('height', height);
                        // Also set CSS for immediate visual feedback
                        image.$element.css('height', height + 'px');
                    } else {
                        image.$element.removeAttr('height');
                        image.$element.css('height', '');
                    }
                }
            }
        },

        // private
        buildModal: function($modal)
        {
            this._modal = $modal;
            var currentDimensions = this._getCurrentDimensions(),
                previewSide = $modal.$modalBody.find('.redactor-modal-side'),
                container = $R.dom('<div>');

            container.addClass('form-item');
            container.addClass('form-item-dimensions');

            // Store original dimensions for aspect ratio calculation
            this._originalDimensions = currentDimensions;

            // Width field
            var widthContainer = $R.dom('<div>').addClass('form-item-dimension');
            var widthLabel = $R.dom('<label>').attr('for', 'modal-image-width').text(this.lang.get('image_width'));
            var widthInput = $R.dom('<input>')
                .attr('type', 'text')
                .attr('name', 'width')
                .attr('id', 'modal-image-width')
                .attr('placeholder', this.lang.get('image_width_placeholder'))
                .val(currentDimensions.width);

            widthContainer.append(widthLabel);
            widthContainer.append(widthInput);

            // Height field
            var heightContainer = $R.dom('<div>').addClass('form-item-dimension');
            var heightLabel = $R.dom('<label>').attr('for', 'modal-image-height').text(this.lang.get('image_height'));
            var heightInput = $R.dom('<input>')
                .attr('type', 'text')
                .attr('name', 'height')
                .attr('id', 'modal-image-height')
                .attr('placeholder', this.lang.get('image_height_placeholder'))
                .val(currentDimensions.height);

            heightContainer.append(heightLabel);
            heightContainer.append(heightInput);

            container.append(widthContainer);
            container.append(heightContainer);

            // Add to the left side below the preview
            previewSide.append(container);

            // Add aspect ratio locking functionality
            this._setupAspectRatioLocking(widthInput, heightInput);
        },

        _setupAspectRatioLocking: function(widthInput, heightInput) {
            var self = this;
            var isUpdating = false;

            // Calculate aspect ratio from original dimensions
            var originalWidth = parseFloat(this._originalDimensions.width) || 0;
            var originalHeight = parseFloat(this._originalDimensions.height) || 0;
            var aspectRatio = originalWidth && originalHeight ? originalWidth / originalHeight : 0;

            // If we don't have both dimensions, try to get them from the actual image
            if (!aspectRatio && this.app.module.image && this.app.module.image.$image && this.app.module.image.$image.$element) {
                var $element = this.app.module.image.$image.$element;
                var naturalWidth = $element.get(0).naturalWidth;
                var naturalHeight = $element.get(0).naturalHeight;

                if (naturalWidth && naturalHeight) {
                    aspectRatio = naturalWidth / naturalHeight;
                }
            }

            // Width change handler
            widthInput.on('input', function() {
                if (isUpdating || !aspectRatio) return;

                var newWidth = parseFloat(this.value);
                if (!isNaN(newWidth) && newWidth > 0) {
                    isUpdating = true;
                    var newHeight = Math.round(newWidth / aspectRatio);
                    heightInput.val(newHeight);
                    isUpdating = false;
                }
            });

            // Height change handler
            heightInput.on('input', function() {
                if (isUpdating || !aspectRatio) return;

                var newHeight = parseFloat(this.value);
                if (!isNaN(newHeight) && newHeight > 0) {
                    isUpdating = true;
                    var newWidth = Math.round(newHeight * aspectRatio);
                    widthInput.val(newWidth);
                    isUpdating = false;
                }
            });
        },

        _getCurrentDimensions: function() {
            var dimensions = { width: '', height: '' };

            if (this.app.module.image && this.app.module.image.$image && this.app.module.image.$image.$element) {
                var $element = this.app.module.image.$image.$element;

                // First check for explicit width/height attributes
                var width = $element.attr('width');
                var height = $element.attr('height');

                if (width) {
                    dimensions.width = width;
                }
                if (height) {
                    dimensions.height = height;
                }

                // If no explicit dimensions, try to get computed dimensions
                if (!width || !height) {
                    var computedStyle = window.getComputedStyle($element.get(0));
                    var computedWidth = computedStyle.width;
                    var computedHeight = computedStyle.height;

                    // Only use computed dimensions if they're not 'auto' and are pixel values
                    if (!width && computedWidth && computedWidth !== 'auto' && computedWidth.endsWith('px')) {
                        dimensions.width = Math.round(parseFloat(computedWidth)).toString();
                    }
                    if (!height && computedHeight && computedHeight !== 'auto' && computedHeight.endsWith('px')) {
                        dimensions.height = Math.round(parseFloat(computedHeight)).toString();
                    }
                }
            }

            return dimensions;
        }
    });
})(Redactor);
