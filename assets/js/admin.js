/**
 * FAQ Knowledge Base - Admin JavaScript v2
 * Tabs, Drag-Drop Reorder, Import/Export
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        initTabs();
        initQuickAdd();
        initCsvImport();
        initCsvExport();
        initReorder();
        initCategorySelect();
    });

    function initTabs() {
        $('.faq-kb-tab').on('click', function() {
            var tabId = $(this).data('tab');
            
            $('.faq-kb-tab').removeClass('active');
            $(this).addClass('active');
            
            $('.faq-kb-tab-content').removeClass('active');
            $('#tab-' + tabId).addClass('active');
        });
    }

    function initQuickAdd() {
        $('#faq-kb-quick-add').on('submit', function(e) {
            e.preventDefault();

            var $form = $(this);
            var $results = $('#quick-add-results');
            var $button = $form.find('button[type="submit"]');
            
            $button.prop('disabled', true).text('Adding...');
            $results.html('');

            $.ajax({
                url: faqKbAdmin.ajaxUrl,
                type: 'POST',
                data: $form.serialize() + '&action=faq_kb_add_item&nonce=' + faqKbAdmin.nonce,
                success: function(response) {
                    if (response.success) {
                        $results.html('<div class="faq-kb-success">' + escapeHtml(response.data.message) + '</div>');
                        var selectedCat = $('#quick_category').val();
                        $form[0].reset();
                        $('#quick_category').val(selectedCat);
                        $('#new-category-wrap').hide();
                        setTimeout(function() { $results.html(''); }, 4000);
                    } else {
                        $results.html('<div class="faq-kb-error">Error: ' + escapeHtml(response.data) + '</div>');
                    }
                },
                error: function() {
                    $results.html('<div class="faq-kb-error">An error occurred. Please try again.</div>');
                },
                complete: function() {
                    $button.prop('disabled', false).text('Add Question');
                }
            });
        });
    }

    function initCsvImport() {
        $('#faq-kb-csv-import').on('submit', function(e) {
            e.preventDefault();

            var $form = $(this);
            var $results = $('#csv-import-results');
            var $button = $form.find('button[type="submit"]');
            var formData = new FormData(this);
            
            formData.append('action', 'faq_kb_import_csv');
            formData.append('nonce', faqKbAdmin.nonce);

            $button.prop('disabled', true).text('Importing...');
            $results.html('<div class="faq-kb-info">Uploading and processing...</div>');

            $.ajax({
                url: faqKbAdmin.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        var html = '<div class="faq-kb-success">';
                        html += '<strong>Import Complete!</strong><br>';
                        html += 'Imported ' + response.data.imported + ' question(s).';
                        if (response.data.errors && response.data.errors.length > 0) {
                            html += '<br><br><strong>Warnings:</strong><ul style="margin: 10px 0 0 20px;">';
                            response.data.errors.forEach(function(err) {
                                html += '<li>' + escapeHtml(err) + '</li>';
                            });
                            html += '</ul>';
                        }
                        html += '</div>';
                        $results.html(html);
                        $form[0].reset();
                    } else {
                        $results.html('<div class="faq-kb-error">Error: ' + escapeHtml(response.data) + '</div>');
                    }
                },
                error: function() {
                    $results.html('<div class="faq-kb-error">Upload failed. Please try again.</div>');
                },
                complete: function() {
                    $button.prop('disabled', false).text('Import CSV');
                }
            });
        });
    }

    function initCsvExport() {
        $('#faq-kb-csv-export').on('submit', function(e) {
            e.preventDefault();

            var $button = $(this).find('button[type="submit"]');
            var categoryId = $('#export_category').val();
            
            $button.prop('disabled', true).text('Preparing...');

            $.ajax({
                url: faqKbAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'faq_kb_export_csv',
                    nonce: faqKbAdmin.nonce,
                    category: categoryId
                },
                success: function(response) {
                    if (response.success) {
                        downloadCSV(response.data.data);
                    } else {
                        alert('Export failed: ' + response.data);
                    }
                },
                error: function() {
                    alert('Export failed. Please try again.');
                },
                complete: function() {
                    $button.prop('disabled', false).text('Download CSV');
                }
            });
        });
    }

    function downloadCSV(data) {
        var csv = data.map(function(row) {
            return row.map(function(cell) {
                var escaped = String(cell).replace(/"/g, '""');
                return '"' + escaped + '"';
            }).join(',');
        }).join('\n');
        
        var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        var link = document.createElement('a');
        var url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', 'faq-export-' + new Date().toISOString().slice(0,10) + '.csv');
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function initReorder() {
        $('#reorder_category').on('change', function() {
            var categoryId = $(this).val();
            var $list = $('#faq-reorder-list');
            
            if (!categoryId) {
                $list.html('<p class="description">Select a category to load questions.</p>');
                return;
            }
            
            $list.html('<div class="faq-kb-info">Loading questions...</div>');
            
            $.ajax({
                url: faqKbAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'faq_kb_get_category_faqs',
                    nonce: faqKbAdmin.nonce,
                    category: categoryId
                },
                success: function(response) {
                    if (response.success && response.data.faqs.length > 0) {
                        var html = '';
                        response.data.faqs.forEach(function(faq) {
                            html += '<div class="faq-kb-reorder-item" data-id="' + faq.ID + '">';
                            html += '<span class="faq-kb-reorder-handle"><span class="dashicons dashicons-menu"></span></span>';
                            html += '<span class="faq-kb-reorder-title">' + escapeHtml(faq.post_title) + '</span>';
                            html += '<span class="faq-kb-reorder-actions"><a href="' + faq.edit_link + '" target="_blank">Edit</a></span>';
                            html += '</div>';
                        });
                        $list.html(html);
                        
                        $list.sortable({
                            handle: '.faq-kb-reorder-handle',
                            placeholder: 'faq-kb-reorder-item ui-sortable-placeholder',
                            update: function() { saveOrder(); }
                        });
                    } else {
                        $list.html('<div class="faq-kb-reorder-empty">No questions in this category yet.</div>');
                    }
                },
                error: function() {
                    $list.html('<div class="faq-kb-error">Failed to load questions.</div>');
                }
            });
        });
    }

    function saveOrder() {
        var $list = $('#faq-reorder-list');
        var $results = $('#reorder-results');
        var order = [];
        
        $list.find('.faq-kb-reorder-item').each(function() {
            order.push($(this).data('id'));
        });
        
        $list.addClass('faq-kb-loading');
        
        $.ajax({
            url: faqKbAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'faq_kb_update_order',
                nonce: faqKbAdmin.nonce,
                order: order
            },
            success: function(response) {
                if (response.success) {
                    $results.html('<div class="faq-kb-success">Order saved!</div>');
                    setTimeout(function() { $results.html(''); }, 2000);
                } else {
                    $results.html('<div class="faq-kb-error">Failed to save order.</div>');
                }
            },
            error: function() {
                $results.html('<div class="faq-kb-error">Failed to save order.</div>');
            },
            complete: function() {
                $list.removeClass('faq-kb-loading');
            }
        });
    }

    function initCategorySelect() {
        $('#quick_category').on('change', function() {
            if ($(this).val() === '__new__') {
                $('#new-category-wrap').show();
                $('#new_category').prop('required', true).focus();
            } else {
                $('#new-category-wrap').hide();
                $('#new_category').prop('required', false);
            }
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

})(jQuery);
