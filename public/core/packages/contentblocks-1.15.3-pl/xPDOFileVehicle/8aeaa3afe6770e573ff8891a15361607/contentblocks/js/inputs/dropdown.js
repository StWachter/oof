(function ($, ContentBlocks) {
    ContentBlocks.fieldTypes.dropdown = function(dom, data) {
        var input = {
            fieldId: data.field,
            select: null,
            options: {}
        };

        input.init = function() {
            dom.addClass('contentblocks-field-loading');
            if (!data.settingType) {
                this.select = dom.find('.contentblocks-field-dropdown select');
                this.loadOptions();
            } else {
                if (data.setting.type_ahead === _('yes')) {
                    this.select = dom.find('select');
                    input.select.select2({
                        selectionCssClass: 'contentblocks-select-setting',
                        dropdownCssClass: 'contentblocks-select-setting-dropdown'
                    }).val(data.value).trigger('change');
                }
            }
        };

        input.loadOptions = function() {
            if (data.value) {
                var opt = $('<option></option>');
                opt.attr('value', data.value);
                opt.text(data.display ? data.display : data.value);
                this.select.append(opt);
                this.select.attr('disabled', 'disabled');
            }

            const rd = {
                action: 'content/dropdown/getlist',
                context: MODx.activePage.record ? MODx.activePage.record.context_key : 'web',
                field: input.fieldId,
                resource: MODx.request.id || 0
            };
            const rdKey = JSON.stringify(rd);

            const processResult = function (result) {
                if (result.results) {
                    input.setOptions(result.results);
                    input.optionsLoaded();
                    if (data.properties.type_ahead === _('yes')) {
                        input.select.select2({
                            selectionCssClass: 'contentblocks-dropdown-inputtype',
                            dropdownCssClass: 'contentblocks-dropdown-inputtype-dropdown'
                        });
                    }
                } else {
                    ContentBlocks.alert(_('contentblocks.dropdown.none_available'))
                }
                dom.removeClass('contentblocks-field-loading');
            };

            // If dropdown options have already been cached by another dropdown input, use the cache.
            if (
                Object.hasOwn(ContentBlocks.requestCache, rdKey)
                && ContentBlocks.requestCache[rdKey] !== 'pending'
            ) {
                processResult(ContentBlocks.requestCache[rdKey]);
                return;
            }

            // If fetching options has started (by another identical dropdown) but not yet finished,
            // wait until finished, and then use the cache values.
            async function waitForCachedOptions() {
                return new Promise(function(resolve, reject) {
                    let interval = 500;
                    const limit = 10000;
                    function checkCache() {
                        if (
                            Object.hasOwn(ContentBlocks.requestCache, rdKey)
                            && ContentBlocks.requestCache[rdKey] !== 'pending'
                        ) {
                            resolve();
                        } else {
                            // Error out if still nothing after 10 seconds
                            if (interval > limit) {
                                reject('Dropdown cache request timed out...');
                            }

                            // Checks the cache twice each second
                            setTimeout(checkCache, interval);
                            interval += interval;
                        }
                    }
                    // Start the checking the cache
                    checkCache();
                });
            }
            if (ContentBlocks.requestCache[rdKey] === 'pending') {
                waitForCachedOptions().then(function () {
                    processResult(ContentBlocks.requestCache[rdKey]);
                }).catch(function(error) {
                    console.error(error);
                });
            }

            // Fetches dropdown options from server
            async function fetchOptions() {
                ContentBlocks.requestCache[rdKey] = 'pending';
                const url = ContentBlocksConfig.connectorUrl + '?' + new URLSearchParams(rd);
                const response = await fetch(url, {
                    headers: {
                        "Content-Type": "application/json",
                        "modAuth": MODx.siteId,
                    },
                });
                return response.json();
            }

            // If there's no cached options, and a request hasn't been sent yet, send it!
            if (!Object.hasOwn(ContentBlocks.requestCache, rdKey)) {
                fetchOptions().then(function(result) {
                    ContentBlocks.requestCache[rdKey] = result;
                    processResult(result);
                });
            }
        };

        input.setOptions = function(options) {
            input.options = options;
            input.optionsLoaded();
        };

        input.optionsLoaded = function() {
            input.select.empty();
            $.each(input.options, function(idx, option) {
                var opt = $('<option></option>');
                opt.attr('value', option.value);
                opt.text(option.display);
                if (option.disabled) {
                    opt.attr('disabled', 'disabled');
                }

                input.select.append(opt);
            });

            if (!data.value) {
                data.value = data.properties.default_value;
            }

            if (data.value) {
                input.select.val(data.value);
            }

            input.select.attr('disabled', null);
        };

        input.getData = function () {
            return {
                value: input.select.val() || '',
                display: input.select.find(':selected').text()
            };
        };

        return input;
    }
})(vcJquery, ContentBlocks);
