/**
 * FAQ Knowledge Base - Frontend JavaScript v2
 * Live AJAX Search + Accordion
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        initAccordions();
        initLiveSearch();
        handleDeepLinks();
    });

    function initAccordions() {
        $(document).on('click', '.faq-kb-question', function(e) {
            e.preventDefault();
            
            var $question = $(this);
            var $answer = $question.closest('.faq-kb-item').find('.faq-kb-answer');
            var isExpanded = $question.attr('aria-expanded') === 'true';
            
            $question.attr('aria-expanded', !isExpanded);
            $answer.attr('aria-hidden', isExpanded);
            
            if (!isExpanded) {
                $answer.slideDown(200);
            } else {
                $answer.slideUp(200);
            }
        });

        $(document).on('keydown', '.faq-kb-question', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).trigger('click');
            }
        });
    }

    function initLiveSearch() {
        var searchTimeout;
        var $searchInputs = $('.faq-kb-live-search');
        
        if (!$searchInputs.length) return;

        $searchInputs.each(function() {
            var $input = $(this);
            var $results = $input.siblings('.faq-kb-search-results');
            
            $input.on('input', function() {
                var query = $(this).val().trim();
                
                clearTimeout(searchTimeout);
                
                if (query.length < 2) {
                    $results.removeClass('active').html('');
                    return;
                }
                
                $results.addClass('active').html('<div class="faq-kb-search-loading">Searching...</div>');
                
                searchTimeout = setTimeout(function() {
                    performSearch(query, $results);
                }, 250);
            });
            
            $input.on('focus', function() {
                var query = $(this).val().trim();
                if (query.length >= 2 && $results.children().length > 0) {
                    $results.addClass('active');
                }
            });
        });
        
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.faq-kb-search-box').length) {
                $('.faq-kb-search-results').removeClass('active');
            }
        });

        $(document).on('keydown', '.faq-kb-live-search', function(e) {
            var $results = $(this).siblings('.faq-kb-search-results');
            var $items = $results.find('.faq-kb-search-result');
            var $focused = $items.filter(':focus');
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if ($focused.length === 0) {
                    $items.first().focus();
                } else {
                    $focused.next('.faq-kb-search-result').focus();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if ($focused.length > 0) {
                    var $prev = $focused.prev('.faq-kb-search-result');
                    if ($prev.length) {
                        $prev.focus();
                    } else {
                        $(this).focus();
                    }
                }
            } else if (e.key === 'Escape') {
                $results.removeClass('active');
            }
        });
    }

    function performSearch(query, $results) {
        $.ajax({
            url: faqKbFrontend.ajaxUrl,
            type: 'POST',
            data: {
                action: 'faq_kb_live_search',
                query: query,
                nonce: faqKbFrontend.nonce
            },
            success: function(response) {
                if (response.success && response.data.results.length > 0) {
                    var html = '';
                    
                    response.data.results.forEach(function(item) {
                        var title = highlightText(item.title, query);
                        var excerpt = highlightText(item.excerpt, query);
                        
                        html += '<a href="' + escapeHtml(item.link) + '" class="faq-kb-search-result">';
                        html += '<div class="faq-kb-search-result-category">' + escapeHtml(item.category) + '</div>';
                        html += '<div class="faq-kb-search-result-title">' + title + '</div>';
                        html += '<div class="faq-kb-search-result-excerpt">' + excerpt + '</div>';
                        html += '</a>';
                    });
                    
                    $results.html(html);
                } else {
                    $results.html('<div class="faq-kb-search-no-results">No results found for "' + escapeHtml(query) + '"</div>');
                }
            },
            error: function() {
                $results.html('<div class="faq-kb-search-no-results">Search error. Please try again.</div>');
            }
        });
    }

    function highlightText(text, query) {
        if (!text || !query) return escapeHtml(text);
        var escaped = escapeHtml(text);
        var regex = new RegExp('(' + escapeRegex(query) + ')', 'gi');
        return escaped.replace(regex, '<span class="faq-kb-highlight">$1</span>');
    }

    function escapeRegex(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function escapeHtml(text) {
        if (!text) return '';
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function handleDeepLinks() {
        var hash = window.location.hash;
        
        if (hash && hash.startsWith('#faq-')) {
            var $target = $(hash);
            
            if ($target.length && $target.hasClass('faq-kb-item')) {
                setTimeout(function() {
                    $target.find('.faq-kb-question').trigger('click');
                    $('html, body').animate({
                        scrollTop: $target.offset().top - 100
                    }, 400);
                }, 100);
            }
        }
    }

})(jQuery);
