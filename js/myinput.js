(function(document) {
    'use strict';

    var TableFilter = (function(myArray) {
        var search_input;

        function _onInputSearch(e) {
            search_input = e.target;
            var search_val = search_input.value.toLowerCase();
            var tables = document.getElementsByClassName('table-responsive');
            myArray.forEach.call(tables, function(table) {
                var row_groups = table.getElementsByTagName('tbody');
                myArray.forEach.call(row_groups, function(row_group) {
                    var rows = row_group.getElementsByTagName('tr');
                    myArray.forEach.call(rows, function(row) {
                        var text_content = row.textContent.toLowerCase();
                        row.style.display = text_content.indexOf(search_val) > -1 ? '' : 'none';
                    });
                });
            });
        }

        return {
            init: function() {
                var inputs = document.getElementsByClassName('search-input');
                myArray.forEach.call(inputs, function(input) {
                    input.oninput = _onInputSearch;
                });
            }
        };
    })(Array.prototype);

    document.addEventListener('readystatechange', function() {
        if (document.readyState === 'complete') {
            TableFilter.init();
        }
    });

})(document);