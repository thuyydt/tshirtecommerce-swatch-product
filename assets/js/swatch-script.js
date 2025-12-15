/**
 * TshirtEcommerce Swatch Product JavaScript
 */

jQuery(document).ready(function($) {
    'use strict';

    // Store selected color data globally
    var selectedSwatchData = {};

    // Initialize image hover behavior on page load
    initializeImageHoverBehavior();
    
    // Check for any pre-selected swatches and disable hover accordingly
    initializePreSelectedSwatches();
    
    // Store original images for all products with swatches (mobile safety)
    storeOriginalImagesForAllProducts();
    
    // Mobile-specific: Add a slight delay to ensure DOM is fully loaded
    setTimeout(function() {
        storeOriginalImagesForAllProducts();
        // Initialize mobile hover functionality after delay and after functions are defined
        if (typeof initializeMobileImageHover === 'function') {
            initializeMobileImageHover();
        }
    }, 500);

    /**
     * Handle "Show More Colors" functionality
     */
    $(document).on('click', '.tshirt-color-more', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var $moreButton = $(this);
        var $swatchContainer = $moreButton.parent();
        var $hiddenSwatches = $swatchContainer.find('.tshirt-swatch-hidden');
        
        // Animate showing all hidden swatches
        $hiddenSwatches.each(function(index) {
            var $swatch = $(this);
            setTimeout(function() {
                $swatch.removeClass('tshirt-swatch-hidden').fadeIn(200);
            }, index * 50); // Stagger the animation
        });
        
        // Fade out and hide the more button
        $moreButton.fadeOut(200, function() {
            $(this).hide();
        });
    });

    /**
     * Store original images for all products with swatches (mobile safety)
     */
    function storeOriginalImagesForAllProducts() {
        $('.tshirt-color-swatches').each(function() {
            var $swatchContainer = $(this);
            var productId = $swatchContainer.data('product-id');
            
            if (productId) {
                var $productContainer = $swatchContainer.closest('.product, .woocommerce-product, .product-item, .type-product');
                var $productImage = $productContainer.find('img.attachment-woocommerce_thumbnail, .woocommerce-loop-product__link img').first();
                
                // If not found, try other common selectors
                if (!$productImage.length) {
                    $productImage = $productContainer.find('img').first();
                }
                
                if ($productImage.length && !$productImage.attr('data-original-src')) {
                    // Store the original image data
                    var currentSrc = $productImage.attr('src');
                    var currentAlt = $productImage.attr('alt');
                    var currentSrcset = $productImage.attr('srcset');
                    var currentSizes = $productImage.attr('sizes');
                    
                    // Check if this is a placeholder/lazy loading image
                    var isPlaceholder = isPlaceholderImage(currentSrc);
                    
                    if (currentSrc && !isPlaceholder) {
                        // Store the real image data
                        $productImage.attr('data-original-src', currentSrc);
                        if (currentAlt) {
                            $productImage.attr('data-original-alt', currentAlt);
                        }
                        if (currentSrcset) {
                            $productImage.attr('data-original-srcset', currentSrcset);
                        }
                        if (currentSizes) {
                            $productImage.attr('data-original-sizes', currentSizes);
                        }
                        
                        // Add a class to indicate we've stored the original data
                        $productImage.addClass('has-stored-original');
                    } else if (isPlaceholder) {
                        // This is a placeholder - try to find the real image source
                        var realImageSrc = findRealImageSource($productImage);
                        if (realImageSrc) {
                            // console.log('Found real image source:', realImageSrc, 'for placeholder:', currentSrc);
                            $productImage.attr('data-original-src', realImageSrc);
                            if (currentAlt) {
                                $productImage.attr('data-original-alt', currentAlt);
                            }
                            $productImage.addClass('has-stored-original');
                        } else {
                            // Wait for lazy loading to complete and try again
                            setTimeout(function() {
                                var newSrc = $productImage.attr('src');
                                if (newSrc && !isPlaceholderImage(newSrc)) {
                                    $productImage.attr('data-original-src', newSrc);
                                    $productImage.addClass('has-stored-original');
                                    // console.log('Stored lazy-loaded image:', newSrc);
                                }
                            }, 1000);
                        }
                    }
                }
            }
        });
    }

    /**
     * Check if an image source is a placeholder
     */
    function isPlaceholderImage(src) {
        if (!src) return true;
        
        // Common placeholder patterns
        var placeholderPatterns = [
            'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', // 1x1 transparent gif
            'data:image/svg+xml', // SVG placeholders
            'data:image/gif;base64,R0lGODlhAQABAIAAAP', // Other 1x1 gifs
            'placeholder.', // Generic placeholder files
            '/placeholder/', // Placeholder directories
            'lazy-load', // Lazy loading indicators
            '1x1.gif', // Common 1x1 gif names
            'blank.gif',
            'transparent.gif',
            'loading.gif'
        ];
        
        return placeholderPatterns.some(function(pattern) {
            return src.indexOf(pattern) !== -1;
        });
    }

    /**
     * Try to find the real image source from various attributes
     */
    function findRealImageSource($img) {
        // Check common lazy loading attributes
        var possibleSources = [
            $img.attr('data-src'),
            $img.attr('data-lazy-src'), 
            $img.attr('data-original'),
            $img.attr('data-srcset') ? $img.attr('data-srcset').split(' ')[0] : null,
            $img.attr('data-large_image'),
            $img.attr('data-thumb'),
            $img.attr('data-image'),
            $img.attr('srcset') ? $img.attr('srcset').split(' ')[0] : null
        ];
        
        // Find the first valid non-placeholder source
        for (var i = 0; i < possibleSources.length; i++) {
            var src = possibleSources[i];
            if (src && !isPlaceholderImage(src)) {
                return src;
            }
        }
        
        return null;
    }

    /**
     * Initialize pre-selected swatches and disable hover effects
     */
    function initializePreSelectedSwatches() {
        $('.tshirt-color-swatch.selected').each(function() {
            var $swatch = $(this);
            var $container = $swatch.closest('.tshirt-color-swatches, .tshirt-color-swatches-single');
            var productId = $container.data('product-id');
            
            if (productId) {
                // Store the selected swatch data
                selectedSwatchData[productId] = {
                    colorHex: $swatch.data('color'),
                    colorName: $swatch.data('color-name'),
                    productId: productId
                };
                
                // Disable hover effect for this product
                disableWooCommerceImageHover(productId);
                
                // Add class to product container for CSS targeting
                var $productContainer = $container.closest('.product, .woocommerce-product, .product-item, .type-product');
                $productContainer.addClass('has-tshirt-swatch-selected');
            }
        });
    }

    /**
     * Initialize hover behavior for products with multiple images
     */
    function initializeImageHoverBehavior() {
        $('.tshirt-product-image').each(function() {
            var $container = $(this);
            var $primaryImage = $container.find('.primary-image');
            var $hoverImage = $container.find('.hover-image');
            
            // If hover image exists and is different from primary, enable hover
            if ($hoverImage.length && $hoverImage.attr('src') && $hoverImage.attr('src') !== $primaryImage.attr('src')) {
                $container.attr('data-has-hover', 'true');
            } else {
                $container.removeAttr('data-has-hover');
            }
        });
    }

    /**
     * Handle color swatch click events
     */
    /**
     * Handle color swatch click events
     */
    $(document).on('click', '.tshirt-color-swatch', function(e) {
        e.preventDefault();
        
        var $swatch = $(this);
        var $container = $swatch.closest('.tshirt-color-swatches, .tshirt-color-swatches-single');
        var productId = $container.data('product-id');
        var colorHex = $swatch.data('color');
        var colorName = $swatch.data('color-name');

        // Check if this swatch is already selected
        var wasSelected = $swatch.hasClass('selected');

        // Visual feedback - select the clicked swatch (or deselect if already selected)
        $container.find('.tshirt-color-swatch').removeClass('selected');
        
        if (!wasSelected) {
            // Select the new swatch and update image
            $swatch.addClass('selected');
            
            // Store selected color data for the product
            selectedSwatchData[productId] = {
                colorHex: colorHex,
                colorName: colorName,
                productId: productId
            };

            // Handle image replacement if enabled
            var $productContainer = $container.closest('.product, .woocommerce-product, .product-item, .type-product');
            
            // Check if image replacement is enabled for this container
            if ($container.hasClass('image-replacement-enabled')) {
                updateProductImageForColor(productId, colorHex, colorName, $container);
            }
            
            // Disable WooCommerce default hover effect when swatch is selected
            disableWooCommerceImageHover(productId);
        } else {
            // Deselect swatch and restore original WooCommerce image
            // console.log('Deselecting swatch for product:', productId);
            delete selectedSwatchData[productId];
            restoreOriginalImage(productId);
            
            // Re-enable WooCommerce default hover effect when swatch is deselected
            enableWooCommerceImageHover(productId);
        }

        // Color selection feedback disabled
        // showColorSelection(colorName, $swatch);

        // update color for a.woocommerce-LoopProduct-link
        var $productLinks = $container.closest('.product, .woocommerce-product, .product-item, .type-product').find('a.woocommerce-loop-product__link, a[href*="/product/"]');
        $productLinks.each(function() {
            var $productLink = $(this);
            var href = $productLink.attr('href');
            
            if (colorHex && !wasSelected) {
                // Remove existing color parameter if present
                var cleanHref = href.replace(/([?&])color=[^&]*&?/, '$1').replace(/[?&]$/, '');
                // Add new color parameter
                var newHref = cleanHref.indexOf('?') > -1 ? 
                    cleanHref + '&color=' + colorHex : 
                    cleanHref + '?color=' + colorHex;
            } else {
                // remove color parameter
                var newHref = href.replace(/([?&])color=[^&]*&?/, '$1').replace(/&$/, '').replace(/\?$/, '');
            }
            $productLink.attr('href', newHref);
        });
    });

    /**
     * Restore original WooCommerce image for a product
     */
    function restoreOriginalImage(productId) {
        // console.log('Attempting to restore original image for product:', productId);
        
        var $productContainer = $('.tshirt-color-swatches[data-product-id="' + productId + '"]').closest('.product, .woocommerce-product, .product-item, .type-product');
        var $productImage = $productContainer.find('img.attachment-woocommerce_thumbnail, .woocommerce-loop-product__link img').first();
        
        // If not found, try other common selectors
        if (!$productImage.length) {
            $productImage = $productContainer.find('img').first();
        }
        
        if ($productImage.length) {
            // console.log('Found product image for restoration:', $productImage);
            
            // Remove any existing classes
            $productImage.removeClass('loading tshirt-image-replaced');
            
            // Try to restore from stored original data
            var originalSrc = $productImage.attr('data-original-src');
            var originalAlt = $productImage.attr('data-original-alt');
            var originalSrcset = $productImage.attr('data-original-srcset');
            var originalSizes = $productImage.attr('data-original-sizes');
            
            // console.log('Original src found:', originalSrc);
            
            // Check if the stored original is actually a placeholder
            if (originalSrc && isPlaceholderImage(originalSrc)) {
                // console.log('Stored original is a placeholder, looking for real image');
                
                // Try to find the real image source
                var realSrc = findRealImageSource($productImage);
                if (realSrc) {
                    // console.log('Found real image source:', realSrc);
                    originalSrc = realSrc;
                    // Update stored data with real source
                    $productImage.attr('data-original-src', realSrc);
                    $productImage.removeAttr('data-is-placeholder');
                } else {
                    // console.log('Could not find real image, using fallback method');
                    originalSrc = null; // Force fallback method
                }
            }
            
            if (originalSrc) {
                // We have stored original data, use it
                $productImage.fadeOut(150, function() {
                    $productImage.attr('src', originalSrc);
                    if (originalAlt) {
                        $productImage.attr('alt', originalAlt);
                    }
                    
                    // Restore srcset and sizes if they existed
                    if (originalSrcset) {
                        $productImage.attr('srcset', originalSrcset);
                    } else {
                        $productImage.removeAttr('srcset');
                    }
                    
                    if (originalSizes) {
                        $productImage.attr('sizes', originalSizes);
                    } else {
                        $productImage.removeAttr('sizes');
                    }
                    
                    // Remove TshirtEcommerce hover events and restore original behavior
                    removeTshirtHoverEffect($productImage);
                    
                    // console.log('Successfully restored original image');
                    $productImage.fadeIn(300);
                });
            } else {
                // console.log('No original src found, using fallback method');
                // No stored original data - try to find the original WooCommerce image
                // This is a fallback for cases where the original wasn't stored properly
                
                // First, try to find real image from lazy loading attributes
                var realSrc = findRealImageSource($productImage);
                if (realSrc) {
                    // console.log('Found real image from lazy loading attributes:', realSrc);
                    $productImage.fadeOut(150, function() {
                        $productImage.attr('src', realSrc);
                        $productImage.removeAttr('srcset sizes');
                        removeTshirtHoverEffect($productImage);
                        $productImage.fadeIn(300);
                    });
                    return; // Exit early if we found a real image
                }
                
                // If that doesn't work, try the old fallback method
                var $productLink = $productContainer.find('a.woocommerce-loop-product__link, a[href*="/product/"]').first();
                if ($productLink.length) {
                    // Try to reload the product image by forcing a refresh
                    var currentSrc = $productImage.attr('src');
                    var fallbackSrc = currentSrc;
                    
                    // Try to get the first attachment image from the DOM
                    var $allImages = $productContainer.find('img');
                    $allImages.each(function() {
                        var imgSrc = $(this).attr('src');
                        if (imgSrc && imgSrc.indexOf('attachment') > -1 && imgSrc !== currentSrc && !isPlaceholderImage(imgSrc)) {
                            fallbackSrc = imgSrc;
                            return false; // Break the loop
                        }
                    });
                    
                    // If we found a different image, use it, otherwise keep current
                    if (fallbackSrc !== currentSrc && !isPlaceholderImage(fallbackSrc)) {
                        $productImage.fadeOut(150, function() {
                            $productImage.attr('src', fallbackSrc);
                            $productImage.removeAttr('srcset sizes');
                            removeTshirtHoverEffect($productImage);
                            // console.log('Used fallback image:', fallbackSrc);
                            $productImage.fadeIn(300);
                        });
                    } else {
                        // Try to force reload the current page's image
                        var imgSrc = $productImage.attr('src');
                        if (imgSrc && !isPlaceholderImage(imgSrc)) {
                            // Image is already real, just remove effects
                            removeTshirtHoverEffect($productImage);
                            // console.log('Current image is real, keeping it:', imgSrc);
                        } else {
                            // Current image is placeholder, try to reload from scratch
                            // console.log('Attempting to reload page image');
                            // Force a refresh by temporarily changing src
                            var timestamp = new Date().getTime();
                            var tempSrc = imgSrc.indexOf('?') > -1 ? imgSrc + '&t=' + timestamp : imgSrc + '?t=' + timestamp;
                            
                            $productImage.fadeOut(150, function() {
                                $productImage.attr('src', tempSrc);
                                removeTshirtHoverEffect($productImage);
                                $productImage.fadeIn(300);
                            });
                        }
                    }
                } else {
                    // Just remove the effects but keep the image as is
                    removeTshirtHoverEffect($productImage);
                    // console.log('No product link found, keeping current image');
                }
            }
        } else {
            // console.log('No product image found for product:', productId);
        }
    }

    /**
     * Update product image when color is selected
     */
    function updateProductImageForColor(productId, colorHex, colorName, $swatchContainer) {
        
        // Find the actual product image to replace - try multiple selectors
        var $productContainer = $swatchContainer.closest('.product, .woocommerce-product, .product-item, .type-product');
        var $productImage = $productContainer.find('img.attachment-woocommerce_thumbnail, .woocommerce-loop-product__link img').first();
        
        // If not found, try other common selectors
        if (!$productImage.length) {
            $productImage = $productContainer.find('img').first();
        }
        
        if (!$productImage.length) {
            return;
        }

        // Get color-specific images from the swatches container data attribute
        var colorImages = $swatchContainer.data('color-images');
        
        if (!colorImages || !colorImages[colorHex]) {
            return;
        }

        var images = colorImages[colorHex];
        
        // Store original WooCommerce image if not already stored
        if (!$productImage.attr('data-original-src')) {
            var currentSrc = $productImage.attr('src');
            var currentAlt = $productImage.attr('alt');
            var currentSrcset = $productImage.attr('srcset');
            var currentSizes = $productImage.attr('sizes');
            
            // First, try to find the real image from lazy loading attributes
            var realImageSrc = findRealImageSource($productImage);
            
            if (realImageSrc && !isPlaceholderImage(realImageSrc)) {
                // Found a real image source, use that
                // console.log('Found real image from attributes:', realImageSrc, 'instead of current src:', currentSrc);
                $productImage.attr('data-original-src', realImageSrc);
                $productImage.attr('data-original-alt', currentAlt);
                
                if (currentSrcset) {
                    $productImage.attr('data-original-srcset', currentSrcset);
                }
                if (currentSizes) {
                    $productImage.attr('data-original-sizes', currentSizes);
                }
            } else if (currentSrc && !isPlaceholderImage(currentSrc)) {
                // Current src is not a placeholder, use it
                $productImage.attr('data-original-src', currentSrc);
                $productImage.attr('data-original-alt', currentAlt);
                
                if (currentSrcset) {
                    $productImage.attr('data-original-srcset', currentSrcset);
                }
                if (currentSizes) {
                    $productImage.attr('data-original-sizes', currentSizes);
                }
            } else {
                // Current src is a placeholder and we couldn't find the real one
                // console.log('Cannot find real image source, current src is placeholder:', currentSrc);
                
                // Wait a bit for lazy loading to complete and try again
                setTimeout(function() {
                    var newSrc = $productImage.attr('src');
                    var newRealSrc = findRealImageSource($productImage);
                    
                    if (newRealSrc && !isPlaceholderImage(newRealSrc)) {
                        // console.log('Found real image after delay:', newRealSrc);
                        $productImage.attr('data-original-src', newRealSrc);
                        $productImage.attr('data-original-alt', currentAlt);
                    } else if (newSrc && !isPlaceholderImage(newSrc)) {
                        // console.log('Found real image src after delay:', newSrc);
                        $productImage.attr('data-original-src', newSrc);
                        $productImage.attr('data-original-alt', currentAlt);
                    } else {
                        // console.log('Still no real image found, skipping original storage');
                        // Don't store anything - let restore function handle this case
                    }
                }, 1000);
                
                // For now, don't store the placeholder
                return;
            }
        }

        // Set loading state
        $productImage.addClass('loading');

        // Function to handle image loading
        function loadImageSafely(imageUrl, callback) {
            if (!imageUrl) {
                callback(false);
                return;
            }
            
            var img = new Image();
            img.onload = function() {
                callback(true, imageUrl);
            };
            img.onerror = function() {
                callback(false);
            };
            img.src = imageUrl;
        }

        // Load TshirtEcommerce color-specific image
        var tshirtImageUrl = images.front || images.main;
        var hoverImageUrl = images.back || images.back_hover || images.front_hover;
        
        loadImageSafely(tshirtImageUrl, function(success, url) {
            $productImage.removeClass('loading');
            
            if (success && url) {
                // Replace with TshirtEcommerce image
                $productImage.attr('src', url);
                $productImage.attr('alt', ($productImage.attr('data-original-alt') || $productImage.attr('alt')).split(' - ')[0] + ' - ' + colorName);
                
                // Remove srcset and sizes to prevent conflicts with new TshirtEcommerce image
                if ($productImage.attr('srcset')) {
                    $productImage.removeAttr('srcset');
                }
                if ($productImage.attr('sizes')) {
                    $productImage.removeAttr('sizes');
                }
                
                $productImage.addClass('tshirt-image-replaced');
                
                // Set up hover effect with TshirtEcommerce back image
                setupTshirtHoverEffect($productImage, url, hoverImageUrl, colorName);
                
                // Add visual feedback
                $productImage.fadeOut(150).fadeIn(300);
                
            } else {
                // Keep original WooCommerce image on error
            }
        });
    }

    /**
     * Update product image when color is selected (for image replacement feature)
     */
    function updateProductImage(productId, colorHex, colorName) {
        var $productContainer = $('.tshirt-color-swatches[data-product-id="' + productId + '"]').closest('.product, .woocommerce-product, .product-item, .type-product');
        
        if (!$productContainer.length) {
            return;
        }

        // Find the product image
        var $productImage = $productContainer.find('.tshirt-replacement-image, .tshirt-product-image img');
        
        if (!$productImage.length) {
            // Try to find WooCommerce standard images if replacement image not found
            $productImage = $productContainer.find('img.attachment-woocommerce_thumbnail, .woocommerce-loop-product__link img').first();
        }

        if (!$productImage.length) {
            return;
        }

        // Show loading state
        $productImage.addClass('loading');
        
        // Make AJAX request to get the color-specific image
        var ajaxData = {
            action: 'tshirt_swatch_get_images',
            nonce: tshirt_swatch_ajax.nonce,
            product_id: productId,
            color_hex: colorHex,
            color_name: colorName
        };

        $.ajax({
            url: tshirt_swatch_ajax.ajax_url,
            type: 'POST',
            data: ajaxData,
            success: function(response) {
                $productImage.removeClass('loading');
                
                if (response.success && response.data.main_image) {
                    // Preload the new image to avoid flicker
                    var newImage = new Image();
                    newImage.onload = function() {
                        $productImage.attr('src', response.data.main_image);
                        $productImage.attr('alt', $productContainer.find('.woocommerce-loop-product__title, h2, .product-title').text() + ' - ' + colorName);
                    };
                    newImage.src = response.data.main_image;
                } else {
                }
            },
            error: function() {
                $productImage.removeClass('loading');
            }
        });
    }

    /**
     * Handle Start Design / Customize Design button clicks
     * Intercept these clicks and add color parameter if a swatch color is selected
     */
    $(document).on('click', 'a[onclick*="variationProduct"], .button[onclick*="variationProduct"]', function(e) {
        var $button = $(this);
        
        // Get product ID from various possible sources
        var productId = getProductIdFromContext($button);
        
        if (productId && selectedSwatchData[productId]) {
            // A color was selected, modify the design URL to include it
            e.preventDefault();
            
            var colorData = selectedSwatchData[productId];
            openDesignerWithColor(productId, colorData.colorHex, colorData.colorName, $button);
            return false;
        }
        // If no color selected, let the original function handle it
    });

    /**
     * Also handle generic design buttons that might not use variationProduct
     */
    $(document).on('click', 'a.button, button.button, .btn', function(e) {
        var $button = $(this);
        var buttonText = $button.text().toLowerCase();
        
        // Check if this is a design button based on common text patterns
        if (buttonText.includes('start design') || 
            buttonText.includes('customize design') || 
            buttonText.includes('design now') ||
            buttonText.includes('personalize') ||
            $button.hasClass('design-button') ||
            $button.hasClass('customize-button')) {
            
            // Get product ID from various possible sources
            var productId = getProductIdFromContext($button);
            
            if (productId && selectedSwatchData[productId]) {
                // A color was selected, modify the design URL to include it
                e.preventDefault();
                
                var colorData = selectedSwatchData[productId];
                openDesignerWithColor(productId, colorData.colorHex, colorData.colorName, $button);
                return false;
            }
        }
    });

    /**
     * Get product ID from button context
     */
    function getProductIdFromContext($button) {
        // Method 1: Try to find product ID from nearby swatch container
        var $swatchContainer = $button.closest('.product, .woocommerce-product-details__short-description, .type-product, .entry-summary').find('.tshirt-color-swatches, .tshirt-color-swatches-single');
        if ($swatchContainer.length) {
            return $swatchContainer.data('product-id');
        }
        
        // Method 2: Try Elementor-specific selectors
        var $elementorProduct = $button.closest('.elementor-product-item, .elementor-widget-woocommerce-products, .elementor-widget-wc-products, .elementor-wc-products');
        if ($elementorProduct.length) {
            var $elementorSwatch = $elementorProduct.find('.tshirt-color-swatches, .tshirt-color-swatches-single');
            if ($elementorSwatch.length) {
                return $elementorSwatch.data('product-id');
            }
            
            // Try to find product ID from Elementor product data
            var $productLink = $elementorProduct.find('a.woocommerce-LoopProduct-link, a[href*="/product/"]').first();
            if ($productLink.length) {
                var href = $productLink.attr('href');
                var productIdMatch = href.match(/[\?&]product[_-]?id[=\/](\d+)|\/product\/[^\/]+[\/?]?$/);
                if (productIdMatch && productIdMatch[1]) {
                    return productIdMatch[1];
                }
            }
        }
        
        // Method 3: Try to get from global WooCommerce product data (single product page)
        if (typeof wc_single_product_params !== 'undefined' && wc_single_product_params.post_id) {
            return wc_single_product_params.post_id;
        }
        
        // Method 4: Look for product ID in the page body class or data attributes
        var bodyClasses = $('body').attr('class');
        if (bodyClasses) {
            var postIdMatch = bodyClasses.match(/postid-(\d+)/);
            if (postIdMatch) {
                return postIdMatch[1];
            }
        }
        
        // Method 5: Try to find from product loop context
        var $productLoop = $button.closest('.product, .woocommerce-product, .product-item');
        if ($productLoop.length) {
            // Look for data attributes
            var productId = $productLoop.data('product-id') || $productLoop.data('product_id');
            if (productId) {
                return productId;
            }
            
            // Look for links that might contain product ID
            var $link = $productLoop.find('a[href*="product"]').first();
            if ($link.length) {
                var href = $link.attr('href');
                // Try different URL patterns
                var patterns = [
                    /[?&]product_id[=\/](\d+)/,
                    /\/product\/[^\/]+\/(\d+)/,
                    /p=(\d+)/
                ];
                
                for (var i = 0; i < patterns.length; i++) {
                    var matches = href.match(patterns[i]);
                    if (matches) {
                        return matches[1];
                    }
                }
            }
        }
        
        // Method 5: Check if there's a form with product data
        var $form = $button.closest('form');
        if ($form.length) {
            var $productIdInput = $form.find('input[name="product_id"], input[name="add-to-cart"]');
            if ($productIdInput.length) {
                return $productIdInput.val();
            }
        }
        
        return null;
    }

    /**
     * Open designer with selected color
     */
    function openDesignerWithColor(productId, colorHex, colorName, $button) {
        // Show loading state
        var originalText = $button.text();
        
        // Store original text in data attribute for restoration
        $button.data('original-text', originalText);
        $button.text('Opening Designer...');
        
        // Option 1: Direct URL redirect (faster, no AJAX call needed)
        var designUrl = buildDesignerUrl(productId, colorHex);
        window.location.href = designUrl;
        
        // Option 2: Use AJAX call (commented out, but available if needed)
        /*
        // Prepare data for AJAX request
        var ajaxData = {
            action: 'tshirt_swatch_select_color',
            nonce: tshirt_swatch_ajax.nonce,
            product_id: productId,
            color_hex: colorHex,
            color_name: colorName
        };

        // Make AJAX request to get designer URL with color
        $.ajax({
            url: tshirt_swatch_ajax.ajax_url,
            type: 'POST',
            data: ajaxData,
            success: function(response) {
                $button.text(originalText);
                
                if (response.success) {
                    // Open designer with the selected color
                    window.location.href = response.data.redirect_url;
                } else {
                    showError('Failed to load designer tool. Please try again.');
                }
            },
            error: function() {
                $button.text(originalText);
                showError('An error occurred. Please try again.');
            }
        });
        */
    }

    /**
     * Build designer URL with the correct format
     */
    function buildDesignerUrl(productId, colorHex) {
        // Get the site URL from WordPress
        var siteUrl = window.location.origin;
        
        // Build URL in the format: design-your-own/?product_id=25&color=FFA500
        return siteUrl + '/design-your-own/?product_id=' + productId + '&color=' + colorHex;
    }

    /**
     * Show color selection feedback - DISABLED
     */
    function showColorSelection(colorName, $swatch) {
        // Color selection feedback disabled to prevent tooltip updates
        return;
        
        // Original functionality commented out
        /*
        // Create or update selection indicator
        var $indicator = $('.tshirt-color-selection-indicator');
        
        if ($indicator.length === 0) {
            $indicator = $('<div class="tshirt-color-selection-indicator"></div>');
            $('body').append($indicator);
        }

        $indicator.html('Selected Color: <strong>' + colorName + '</strong><br><small>Now click "Start Design" or "Customize Design" to continue</small>').fadeIn();

        // Position near the clicked swatch
        var swatchOffset = $swatch.offset();
        $indicator.css({
            position: 'absolute',
            top: swatchOffset.top - 45,
            left: swatchOffset.left,
            background: 'rgba(0, 0, 0, 0.9)',
            color: 'white',
            padding: '8px 12px',
            borderRadius: '6px',
            fontSize: '12px',
            zIndex: 9999,
            whiteSpace: 'nowrap',
            boxShadow: '0 2px 8px rgba(0, 0, 0, 0.2)',
            maxWidth: '250px',
            lineHeight: '1.3'
        });

        // Hide after a longer delay since there's no modal
        setTimeout(function() {
            $indicator.fadeOut();
        }, 3000);
        */
    }

    /**
     * Show design confirmation modal - DISABLED
     * Modal functionality removed to streamline user experience
     */
    /*
    function showDesignConfirmation(data, callback) {
        var modal = $('<div class="tshirt-swatch-modal-overlay">' +
                        '<div class="tshirt-swatch-modal">' +
                            '<div class="tshirt-swatch-modal-content">' +
                                '<h3>Design Your Product</h3>' +
                                '<p>You\'ve selected <strong>' + data.color_name + '</strong> for <strong>' + data.product_name + '</strong>.</p>' +
                                '<p>Click "Start Designing" to open the designer tool with your selected color.</p>' +
                                '<div class="tshirt-swatch-modal-buttons">' +
                                    '<button class="btn btn-primary tshirt-design-btn">Start Designing</button>' +
                                    '<button class="btn btn-secondary tshirt-cancel-btn">Cancel</button>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                      '</div>');

        $('body').append(modal);
        modal.fadeIn();

        // Handle button clicks
        modal.find('.tshirt-design-btn').on('click', function() {
            modal.remove();
            if (typeof callback === 'function') {
                callback();
            }
        });

        modal.find('.tshirt-cancel-btn').on('click', function() {
            modal.fadeOut(function() {
                modal.remove();
            });
            // Reset swatch selection
            $('.tshirt-color-swatch.selected').removeClass('selected');
        });

        // Close on overlay click
        modal.on('click', function(e) {
            if (e.target === this) {
                $(this).find('.tshirt-cancel-btn').click();
            }
        });
    }
    */

    /**
     * Show error message
     */
    function showError(message) {
        var $error = $('<div class="tshirt-swatch-error">' + message + '</div>');
        
        $error.css({
            position: 'fixed',
            top: '20px',
            right: '20px',
            background: '#dc3545',
            color: 'white',
            padding: '10px 15px',
            borderRadius: '4px',
            zIndex: 9999,
            fontSize: '14px',
            maxWidth: '300px'
        });

        $('body').append($error);

        setTimeout(function() {
            $error.fadeOut(function() {
                $error.remove();
            });
        }, 3000);
    }

    /**
     * Handle hover effects for better UX
     */
    // $(document).on('mouseenter', '.tshirt-color-swatch', function() {
    //     var $this = $(this);
    //     var colorName = $this.data('color-name');
        
    //     // Create hover tooltip if not exists
    //     if (!$this.find('.swatch-tooltip').length) {
    //         var tooltip = $('<span class="swatch-tooltip">' + colorName + '</span>');
    //         $this.append(tooltip);
    //     }
    // });

    $(document).on('mouseenter', '.tshirt-color-swatch', function(e) {
        var $swatch = $(this);
        var colorName = $swatch.attr('data-color-name');
        
        // Skip if tooltip is disabled or no color name
        if (!colorName || $swatch.closest('.tshirt-color-swatches').hasClass('no-tooltip')) {
            return;
        }
        
        // Remove any existing tooltips first
        $('.tshirt-swatch-tooltip').remove();
        
        // Create and position tooltip
        var $tooltip = $('<div class="tshirt-swatch-tooltip">' + colorName + '</div>');
        $('body').append($tooltip);
        
        // Position tooltip above the swatch
        var offset = $swatch.offset();
        var tooltipWidth = $tooltip.outerWidth();
        var tooltipHeight = $tooltip.outerHeight();
        var swatchWidth = $swatch.outerWidth();
        
        $tooltip.css({
            top: offset.top - tooltipHeight - 8,
            left: offset.left + (swatchWidth / 2) - (tooltipWidth / 2)
        });
        
        // Show tooltip with fade in
        setTimeout(function() {
            $tooltip.addClass('show');
        }, 10);
    });

    $(document).on('mouseleave', '.tshirt-color-swatch', function() {
        $('.tshirt-swatch-tooltip').removeClass('show');
        setTimeout(function() {
            $('.tshirt-swatch-tooltip').remove();
        }, 200);
    });

    /**
     * Initialize tooltips and enhance accessibility
     */
    function initializeSwatches() {
        $('.tshirt-color-swatch').each(function() {
            var $swatch = $(this);
            var colorName = $swatch.data('color-name');
            
            // Add ARIA labels for accessibility
            $swatch.attr('role', 'button')
                   .attr('aria-label', 'Select ' + colorName + ' color')
                   .attr('tabindex', '0');

            // Handle keyboard navigation
            $swatch.on('keypress', function(e) {
                if (e.which === 13 || e.which === 32) { // Enter or Space
                    e.preventDefault();
                    $(this).click();
                }
            });
            
            // Check if this swatch is already selected and disable hover if needed
            if ($swatch.hasClass('selected')) {
                var $container = $swatch.closest('.tshirt-color-swatches, .tshirt-color-swatches-single');
                var productId = $container.data('product-id');
                if (productId) {
                    disableWooCommerceImageHover(productId);
                }
            }
        });
    }

    /**
     * Restore original button text for buttons that were left in "Opening Designer..." state
     */
    function restoreButtonTexts() {
        $('a[onclick*="variationProduct"], .button[onclick*="variationProduct"], a.button, button.button, .btn').each(function() {
            var $button = $(this);
            var originalText = $button.data('original-text');
            
            // If button text is "Opening Designer..." and we have original text stored, restore it
            if ($button.text() === 'Opening Designer...' && originalText) {
                $button.text(originalText);
            }
        });
    }

    // Initialize when DOM is ready
    initializeSwatches();
    initializePreSelectedSwatches();
    
    // Restore any button texts that were left in "Opening Designer..." state
    restoreButtonTexts();

    // Re-initialize for dynamically loaded content
    $(document).on('DOMNodeInserted', function(e) {
        if ($(e.target).find('.tshirt-color-swatch').length) {
            initializeSwatches();
            initializePreSelectedSwatches();
        }
    });

    // Elementor compatibility - listen for Elementor frontend events
    if (typeof elementorFrontend !== 'undefined') {
        elementorFrontend.hooks.addAction('frontend/element_ready/global', function($scope) {
            // Re-initialize swatches when Elementor renders widgets
            setTimeout(function() {
                if ($scope.find('.tshirt-color-swatch').length) {
                    initializeSwatches();
                    initializePreSelectedSwatches();
                }
            }, 100);
        });

        // Specific hooks for WooCommerce widgets
        elementorFrontend.hooks.addAction('frontend/element_ready/woocommerce-products.default', function($scope) {
            setTimeout(function() {
                initializeSwatches();
                initializePreSelectedSwatches();
            }, 200);
        });

        elementorFrontend.hooks.addAction('frontend/element_ready/wc-products.default', function($scope) {
            setTimeout(function() {
                initializeSwatches();
                initializePreSelectedSwatches();
            }, 200);
        });
    }

    // Handle Elementor AJAX loading
    $(document).ajaxComplete(function(event, xhr, settings) {
        // Check if this is an Elementor AJAX request
        if (settings.url && (settings.url.indexOf('elementor') !== -1 || settings.url.indexOf('woocommerce') !== -1)) {
            setTimeout(function() {
                initializeSwatches();
                initializePreSelectedSwatches();
            }, 300);
        }
    });

    // Custom event for re-initialization
    $(document).on('tshirt-swatch-reinit', function() {
        setTimeout(function() {
            initializeSwatches();
            initializePreSelectedSwatches();
        }, 50);
    });

    /**
     * Integration with WooCommerce variation handling
     */
    $('form.variations_form').on('found_variation', function() {
        // Re-initialize swatches when variation is selected
        setTimeout(function() {
            initializeSwatches();
            initializePreSelectedSwatches();
        }, 100);
    });

    /**
     * Disable WooCommerce default image hover effect
     */
    function disableWooCommerceImageHover(productId) {
        
        // Validate input
        if (!productId) {
            console.error('Invalid product ID passed to disableWooCommerceImageHover:', productId);
            return;
        }
        
        // Find the product container using the product ID
        var $productContainer = $('.tshirt-color-swatches[data-product-id="' + productId + '"]').closest('.product, .woocommerce-product, .product-item, .type-product');
        
        if (!$productContainer.length) {
            return;
        }
        
        // Add class to the product container for CSS targeting
        $productContainer.addClass('has-tshirt-swatch-selected');
        $productContainer.addClass('tshirt-swatch-hover-disabled');
        
        // Find WooCommerce product images
        var $productImages = $productContainer.find('img.attachment-woocommerce_thumbnail, img.wp-post-image, img.wp-post-image-secondary');
        
        if ($productImages.length) {
            $productImages.each(function() {
                var $img = $(this);
                
                // Add the hover-disabled class
                $img.addClass('tshirt-swatch-hover-disabled');
                
                // Store and disable pointer events if needed
                var currentPointerEvents = $img.css('pointer-events');
                if (currentPointerEvents && currentPointerEvents !== 'none') {
                    $img.data('original-pointer-events', currentPointerEvents);
                    $img.css('pointer-events', 'auto'); // Keep clickable but disable theme hover
                }
            });
        }
    }

    /**
     * Re-enable WooCommerce default image hover effect
     */
    function enableWooCommerceImageHover(productId) {
        
        // Validate input
        if (!productId) {
            return;
        }
        
        var $productContainer = $('.tshirt-color-swatches[data-product-id="' + productId + '"]').closest('.product, .woocommerce-product, .product-item, .type-product');
        
        if (!$productContainer.length) {
            return;
        }
        
        // Remove class from product container
        $productContainer.removeClass('has-tshirt-swatch-selected');
        $productContainer.removeClass('tshirt-swatch-hover-disabled');
        
        // Find WooCommerce product images
        var $productImages = $productContainer.find('img.attachment-woocommerce_thumbnail, img.wp-post-image, img.wp-post-image-secondary');
        
        if ($productImages.length) {
            $productImages.each(function() {
                var $img = $(this);
                
                // Remove the hover-disabled class
                $img.removeClass('tshirt-swatch-hover-disabled');
                
                // Restore original pointer events style if it was stored
                var originalPointerEvents = $img.data('original-pointer-events');
                if (originalPointerEvents) {
                    $img.css('pointer-events', originalPointerEvents);
                    $img.removeData('original-pointer-events');
                }
            });
        }
    }
});

function setupTshirtHoverEffect($productImage, frontImageUrl, backImageUrl, colorName) {
    // Remove any existing hover events first
    removeTshirtHoverEffect($productImage);
    
    // Only set up hover if we have a different back image
    if (backImageUrl && backImageUrl !== frontImageUrl) {
        // Store the current front and back URLs
        $productImage.attr('data-tshirt-front', frontImageUrl);
        $productImage.attr('data-tshirt-back', backImageUrl);
        
        // Preload the back image
        var backImg = new Image();
        backImg.onload = function() {
            // Create function references that we can remove later
            var hoverEnter = function() {
                this.src = backImageUrl;
            };
            
            var hoverLeave = function() {
                this.src = frontImageUrl;
            };
            
            // Store function references for removal later
            $productImage.data('tshirt-hover-enter', hoverEnter);
            $productImage.data('tshirt-hover-leave', hoverLeave);
            
            // Get DOM element and add event listeners
            var imgElement = $productImage[0];
            imgElement.addEventListener('mouseenter', hoverEnter);
            imgElement.addEventListener('mouseleave', hoverLeave);
            
        };
        backImg.onerror = function() {
        };
        backImg.src = backImageUrl;
    } else {
    }
}

/**
 * Remove TshirtEcommerce hover effect
 */
function removeTshirtHoverEffect($productImage) {
    if ($productImage.length > 0) {
        var imgElement = $productImage[0];
        
        // Get stored function references
        var hoverEnter = $productImage.data('tshirt-hover-enter');
        var hoverLeave = $productImage.data('tshirt-hover-leave');
        
        // Remove event listeners if they exist
        if (hoverEnter) {
            imgElement.removeEventListener('mouseenter', hoverEnter);
            $productImage.removeData('tshirt-hover-enter');
        }
        
        if (hoverLeave) {
            imgElement.removeEventListener('mouseleave', hoverLeave);
            $productImage.removeData('tshirt-hover-leave');
        }
        
        // Clean up data attributes
        $productImage.removeAttr('data-tshirt-front');
        $productImage.removeAttr('data-tshirt-back');
        
    }
}

/**
 * CSS for dynamically created elements
 */
jQuery(document).ready(function($) {
    // Add dynamic styles - Modal styles removed as modal functionality is disabled
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .tshirt-color-selection-indicator {
                display: none;
                pointer-events: none;
            }
            
            /* Enhanced swatch selection styling */
            .tshirt-color-swatch.selected {
                border-color: #333 !important;
                box-shadow: 0 0 0 2px #fff, 0 0 0 4px #333 !important;
                transform: scale(1.1) !important;
            }
            
            /* Better visual feedback for selected state */
            .tshirt-color-swatch.selected:hover {
                transform: scale(1.1) !important;
            }
            
            /* Additional rules to prevent WooCommerce image hover when swatch is selected */
            .product.has-tshirt-swatch-selected .wp-post-image-secondary,
            .product.has-tshirt-swatch-selected:hover .wp-post-image-secondary,
            .woocommerce-product.has-tshirt-swatch-selected .wp-post-image-secondary,
            .woocommerce-product.has-tshirt-swatch-selected:hover .wp-post-image-secondary,
            .product-item.has-tshirt-swatch-selected .wp-post-image-secondary,
            .product-item.has-tshirt-swatch-selected:hover .wp-post-image-secondary,
            .type-product.has-tshirt-swatch-selected .wp-post-image-secondary,
            .type-product.has-tshirt-swatch-selected:hover .wp-post-image-secondary {
                display: none !important;
                opacity: 0 !important;
                visibility: hidden !important;
            }
            
            .product.has-tshirt-swatch-selected:hover img,
            .woocommerce-product.has-tshirt-swatch-selected:hover img,
            .product-item.has-tshirt-swatch-selected:hover img,
            .type-product.has-tshirt-swatch-selected:hover img {
                opacity: 1 !important;
                transform: none !important;
                filter: none !important;
                scale: none !important;
            }
        `)
        .appendTo('head');

    /**
     * Initialize mobile image hover functionality for tshirtecommerce products
     * This function adds click functionality to replicate desktop hover behavior on mobile
     */
    function initializeMobileImageHover() {
        // Only initialize on touch devices
        if (!isTouchDevice()) {
            return;
        }

        // Mobile image hover handler for tshirtecommerce products
        var MobileImageHover = {
            
            bindEvents: function() {
                var self = this;
                
                // Handle product thumbnails and images click to show hover effects
                $(document).off('click.mobileHover'); // Remove existing handlers
                
                // Handle tshirtecommerce product images
                $(document).on('click.mobileHover', '.tshirt-color-swatches', function(e) {
                    // Don't interfere with swatch clicks
                    if ($(e.target).hasClass('tshirt-color-swatch') || $(e.target).hasClass('tshirt-color-more')) {
                        return;
                    }
                    
                    var $swatchContainer = $(this);
                    var $productContainer = $swatchContainer.closest('.product, .woocommerce-product, .product-item, .type-product');
                    var $productImage = $productContainer.find('img.attachment-woocommerce_thumbnail, .woocommerce-loop-product__link img').first();
                    
                    if ($productImage.length) {
                        self.handleProductImageClick($productImage, $productContainer, e);
                    }
                });
                
                // Handle product images directly
                $(document).on('click.mobileHover', '.woocommerce-loop-product__link img, img.attachment-woocommerce_thumbnail', function(e) {
                    var $image = $(this);
                    var $productContainer = $image.closest('.product, .woocommerce-product, .product-item, .type-product');
                    
                    // Only handle if this product has tshirtecommerce swatches
                    if ($productContainer.find('.tshirt-color-swatches').length > 0) {
                        e.preventDefault();
                        e.stopPropagation();
                        self.handleProductImageClick($image, $productContainer, e);
                    }
                });
                
                // Add touch-specific event handling for better mobile experience
                if (this.isTouchDevice()) {
                    $(document).on('touchend.mobileHover', '.woocommerce-loop-product__link img, img.attachment-woocommerce_thumbnail', function(e) {
                        var $image = $(this);
                        var $productContainer = $image.closest('.product, .woocommerce-product, .product-item, .type-product');
                        
                        // Only handle if this product has tshirtecommerce swatches
                        if ($productContainer.find('.tshirt-color-swatches').length > 0) {
                            // Don't prevent default on touchend - let click handler do the work
                            // This just provides additional visual feedback
                            $image.addClass('mobile-touch-active');
                            setTimeout(function() {
                                $image.removeClass('mobile-touch-active');
                            }, 150);
                        }
                    });
                }
            },
            
            handleProductImageClick: function($image, $container, event) {
                var self = this;
                var productId = $container.find('.tshirt-color-swatches').data('product-id');
                
                // Check if this product has image replacement enabled
                var $swatchContainer = $container.find('.tshirt-color-swatches');
                var hasImageReplacement = $swatchContainer.hasClass('image-replacement-enabled');
                
                if (hasImageReplacement) {
                    // Handle image cycling for products with color images
                    self.handleImageCycling($image, $container, productId);
                } else {
                    // Standard mobile hover behavior for products without color images
                    self.handleStandardMobileHover($image, $container);
                }
            },
            
            handleImageCycling: function($image, $container, productId) {
                var self = this;
                var $swatchContainer = $container.find('.tshirt-color-swatches');
                var colorImages = $swatchContainer.data('color-images');
                
                if (!colorImages || typeof colorImages !== 'object') {
                    // Fallback to standard behavior if no color images
                    self.handleStandardMobileHover($image, $container);
                    return;
                }
                
                // Get current image state
                var currentState = $image.data('mobile-image-state') || 'original';
                var selectedColor = this.getCurrentSelectedColor($container);
                
                if (!selectedColor && Object.keys(colorImages).length > 0) {
                    // No color selected, use first available color
                    selectedColor = Object.keys(colorImages)[0];
                }
                
                if (selectedColor && colorImages[selectedColor]) {
                    var colorImageData = colorImages[selectedColor];
                    var frontImage = colorImageData.front;
                    var backImage = colorImageData.back || colorImageData.front_hover;
                    
                    // When color is selected, cycle only through TshirtEcommerce images: front -> back -> front
                    // Do not include original WooCommerce image in the cycle
                    switch (currentState) {
                        case 'original':
                            // Start with front image when coming from original
                            if (frontImage) {
                                self.switchToImage($image, frontImage, 'front', 'Front View');
                            } else if (backImage) {
                                self.switchToImage($image, backImage, 'back', 'Back View');
                            } else {
                                self.handleStandardMobileHover($image, $container);
                            }
                            break;
                            
                        case 'front':
                            // From front, go to back (if different), otherwise back to front
                            if (backImage && backImage !== frontImage) {
                                self.switchToImage($image, backImage, 'back', 'Back View');
                            } else {
                                // If no back image or same as front, stay on front
                                self.switchToImage($image, frontImage, 'front', 'Front View');
                            }
                            break;
                            
                        case 'back':
                            // From back, go back to front (not to original WooCommerce image)
                            if (frontImage) {
                                self.switchToImage($image, frontImage, 'front', 'Front View');
                            } else {
                                // Fallback to back if no front
                                self.switchToImage($image, backImage, 'back', 'Back View');
                            }
                            break;
                            
                        default:
                            // Default case - start with front
                            if (frontImage) {
                                self.switchToImage($image, frontImage, 'front', 'Front View');
                            } else if (backImage) {
                                self.switchToImage($image, backImage, 'back', 'Back View');
                            } else {
                                self.handleStandardMobileHover($image, $container);
                            }
                            break;
                    }
                } else {
                    // No color data available, use standard hover
                    self.handleStandardMobileHover($image, $container);
                }
                
                // Add visual feedback
                self.addVisualFeedback($container);
            },
            
            handleStandardMobileHover: function($image, $container) {
                var self = this;
                
                // Remove previous active states from other products
                $('.mobile-hover-active').removeClass('mobile-hover-active');
                
                // Toggle mobile hover state
                if ($container.hasClass('mobile-hover-active')) {
                    $container.removeClass('mobile-hover-active');
                    self.removeImageEnhancement($image);
                } else {
                    $container.addClass('mobile-hover-active');
                    
                    // Show enhanced view
                    self.showImageEnhancement($image, $container);
                    
                    // Trigger hover-like effects
                    self.triggerHoverEffects($container);
                    
                    // Add visual feedback
                    self.addVisualFeedback($container);
                }
            },
            
            switchToImage: function($image, newImageSrc, newState, stateLabel) {
                var self = this;
                
                if (!newImageSrc || newImageSrc === $image.attr('src')) {
                    return;
                }
                
                // Store original image data if not already stored
                if (!$image.attr('data-original-src')) {
                    $image.attr('data-original-src', $image.attr('src'));
                    if ($image.attr('alt')) {
                        $image.attr('data-original-alt', $image.attr('alt'));
                    }
                }
                
                // Add loading state
                $image.addClass('loading mobile-image-switching');
                
                // Create new image to preload
                var $newImage = new Image();
                $newImage.onload = function() {
                    // Fade out current image
                    $image.fadeOut(150, function() {
                        // Update image source and state
                        $image.attr('src', newImageSrc);
                        $image.data('mobile-image-state', newState);
                        
                        // Update alt text for accessibility
                        var originalAlt = $image.attr('data-original-alt') || $image.attr('alt') || '';
                        $image.attr('alt', originalAlt + ' - ' + stateLabel);
                        
                        // Remove loading state and fade in
                        $image.removeClass('loading mobile-image-switching');
                        $image.addClass('mobile-image-switched mobile-enhanced');
                        $image.fadeIn(200);
                        
                        // Show state indicator
                        self.showImageStateIndicator($image, stateLabel);
                    });
                };
                
                $newImage.onerror = function() {
                    // Handle image load error
                    $image.removeClass('loading mobile-image-switching');
                    console.log('Failed to load image:', newImageSrc);
                };
                
                $newImage.src = newImageSrc;
            },
            
            restoreOriginalImage: function($image) {
                var originalSrc = $image.attr('data-original-src');
                var originalAlt = $image.attr('data-original-alt');
                
                if (originalSrc && originalSrc !== $image.attr('src')) {
                    $image.addClass('loading');
                    $image.fadeOut(150, function() {
                        $image.attr('src', originalSrc);
                        if (originalAlt) {
                            $image.attr('alt', originalAlt);
                        }
                        $image.data('mobile-image-state', 'original');
                        $image.removeClass('loading mobile-enhanced mobile-image-switched');
                        $image.fadeIn(200);
                    });
                } else {
                    // Just reset state if same image
                    $image.data('mobile-image-state', 'original');
                    $image.removeClass('mobile-enhanced mobile-image-switched');
                }
                
                // Hide state indicator
                this.hideImageStateIndicator($image);
            },
            
            getCurrentSelectedColor: function($container) {
                var $selectedSwatch = $container.find('.tshirt-color-swatch.selected');
                if ($selectedSwatch.length > 0) {
                    return $selectedSwatch.data('color');
                }
                return null;
            },
            
            showImageStateIndicator: function($image, stateLabel) {
                // Remove existing indicators
                $image.siblings('.mobile-image-state-indicator').remove();
                
                // Check if a color is selected - only show indicator if color is selected
                var $container = $image.closest('.product, .woocommerce-product, .product-item, .type-product');
                var selectedColor = this.getCurrentSelectedColor($container);
                
                // If no color is selected, don't show the indicator
                if (!selectedColor) {
                    return;
                }
                
                // Add state indicator with tap instruction for first interaction
                var currentState = $image.data('mobile-image-state') || 'original';
                var indicatorText = stateLabel;
                
                if (currentState === 'front') {
                    indicatorText += ' • Tap for back view';
                } else if (currentState === 'back') {
                    indicatorText += ' • Tap for front view';
                } else if (currentState === 'original' && stateLabel !== 'Original') {
                    indicatorText += ' • Tap for back view';
                }
                
                // Add instruction for returning to original image
                // if (currentState === 'front' || currentState === 'back') {
                //     indicatorText += ' • Tap color to restore original';
                // }
                
                var $indicator = $('<div class="mobile-image-state-indicator">' + indicatorText + '</div>');
                $image.parent().css('position', 'relative').append($indicator);
                
                // Auto-hide after 3 seconds
                setTimeout(function() {
                    $indicator.fadeOut(300, function() {
                        $indicator.remove();
                    });
                }, 3000);
            },
            
            hideImageStateIndicator: function($image) {
                $image.siblings('.mobile-image-state-indicator').fadeOut(300, function() {
                    $(this).remove();
                });
            },
            
            showImageEnhancement: function($image, $container) {
                // Enhanced image display with zoom-like effect
                $image.addClass('mobile-enhanced');
                
                // Check if there are color images that can be shown
                var $swatchContainer = $container.find('.tshirt-color-swatches');
                if ($swatchContainer.hasClass('image-replacement-enabled')) {
                    var colorImages = $swatchContainer.data('color-images');
                    if (colorImages && typeof colorImages === 'object') {
                        this.showColorPreview($container, colorImages);
                    }
                }
                
                // Auto-hide after 3 seconds if not interacted with
                setTimeout(function() {
                    if ($container.hasClass('mobile-hover-active')) {
                        $container.removeClass('mobile-hover-active');
                        $image.removeClass('mobile-enhanced');
                    }
                }, 3000);
            },
            
            removeImageEnhancement: function($image) {
                $image.removeClass('mobile-enhanced');
            },
            
            showColorPreview: function($container, colorImages) {
                // Show first few colors as a preview
                var $swatchContainer = $container.find('.tshirt-color-swatches');
                var $swatches = $swatchContainer.find('.tshirt-color-swatch:not(.tshirt-swatch-hidden)');
                
                // Highlight available color swatches
                $swatches.addClass('mobile-highlighted');
                
                setTimeout(function() {
                    $swatches.removeClass('mobile-highlighted');
                }, 2000);
            },
            
            triggerHoverEffects: function($container) {
                // Simulate hover effects that would occur on desktop
                $container.addClass('mobile-hover-simulation');
                
                // Remove after animation
                setTimeout(function() {
                    $container.removeClass('mobile-hover-simulation');
                }, 300);
            },
            
            addVisualFeedback: function($container) {
                // Add visual feedback for mobile interactions
                $container.addClass('mobile-touch-feedback');
                setTimeout(function() {
                    $container.removeClass('mobile-touch-feedback');
                }, 200);
            },
            
            isTouchDevice: function() {
                return (('ontouchstart' in window) ||
                       (navigator.maxTouchPoints > 0) ||
                       (navigator.msMaxTouchPoints > 0) ||
                       window.matchMedia('(hover: none)').matches);
            }
        };
        
        // Initialize event bindings
        MobileImageHover.bindEvents();
        
        // Re-initialize on AJAX content changes (WooCommerce shop filters, etc.)
        $(document).ajaxComplete(function() {
            setTimeout(function() {
                MobileImageHover.bindEvents();
            }, 100);
        });
    }

    /**
     * Detect if device supports touch
     */
    function isTouchDevice() {
        return (('ontouchstart' in window) ||
               (navigator.maxTouchPoints > 0) ||
               (navigator.msMaxTouchPoints > 0) ||
               window.matchMedia('(hover: none)').matches);
    }

    // Initialize mobile hover functionality after all functions are defined
    initializeMobileImageHover();
});
