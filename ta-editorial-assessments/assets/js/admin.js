/**
 * TA Editorial Assessments - Admin JavaScript
 *
 * Handles character counter and repeatable rubric rows.
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        
        // Character Counter for Reviewer Notes
        initCharacterCounter();
        
        // Repeatable Rubric Rows
        initRubricRows();
        
    });

    /**
     * Initialize character counter
     */
    function initCharacterCounter() {
        $('textarea[data-char-counter="true"]').on('input', function() {
            var maxLength = $(this).attr('maxlength');
            var currentLength = $(this).val().length;
            var counter = $(this).siblings('.ta-char-counter').find('.ta-char-count');
            
            counter.text(currentLength);
            
            if (currentLength >= maxLength) {
                counter.css('color', '#a00');
            } else {
                counter.css('color', '#666');
            }
        }).trigger('input');
    }

    /**
     * Initialize repeatable rubric rows
     */
    function initRubricRows() {
        var wrapper = $('#ta-rubric-rows');
        var addButton = $('#ta-add-rubric-row');
        var rowIndex = wrapper.find('.ta-rubric-row').length;

        // Add new row
        addButton.on('click', function(e) {
            e.preventDefault();
            addRubricRow(wrapper, rowIndex);
            rowIndex++;
        });

        // Remove row
        wrapper.on('click', '.ta-remove-row', function(e) {
            e.preventDefault();
            var row = $(this).closest('.ta-rubric-row');
            row.fadeOut(300, function() {
                $(this).remove();
            });
        });
    }

    /**
     * Add a new rubric row
     */
    function addRubricRow(wrapper, index) {
        var newRow = `
            <div class="ta-rubric-row" data-index="${index}" style="display: none;">
                <a href="#" class="ta-remove-row" title="${taAssessmentsAdmin.removeRowText}">&times;</a>
                <div class="ta-field">
                    <label for="ta_rubric_${index}_criteria">
                        ${taAssessmentsAdmin.criteriaText || 'Criteria'}
                    </label>
                    <input type="text" 
                           id="ta_rubric_${index}_criteria" 
                           name="ta_rubric[${index}][criteria]" 
                           value="" 
                           class="wide-text">
                </div>
                <div class="ta-field">
                    <label for="ta_rubric_${index}_description">
                        ${taAssessmentsAdmin.descriptionText || 'Description'}
                    </label>
                    <textarea id="ta_rubric_${index}_description" 
                              name="ta_rubric[${index}][description]" 
                              rows="2" 
                              class="wide-text"></textarea>
                </div>
                <div class="ta-field">
                    <label for="ta_rubric_${index}_points">
                        ${taAssessmentsAdmin.pointsText || 'Points'}
                    </label>
                    <div class="ta-points-wrapper">
                        <input type="number" 
                               id="ta_rubric_${index}_points" 
                               name="ta_rubric[${index}][points]" 
                               value="" 
                               min="0" 
                               step="1"
                               class="small-text">
                        <span>points</span>
                    </div>
                </div>
            </div>
        `;

        wrapper.append(newRow);
        wrapper.find('.ta-rubric-row:last').fadeIn(300);
    }

})(jQuery);
