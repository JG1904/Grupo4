window.onload = function filtrofecha() {
    // Set the max attribute of datePicker1 to today's date
    const today = new Date().toISOString().split('T')[0];
    $('#datePickerId').attr('max', today);
    $('#datefilterfrom').attr('max', today);
    $("#datePickerId").focus();
    var error_message = "Please add first name.";
  
    $("#datePickerId").blur(function() {
            if ($(this).val() != '')
            {
                $("#datefilterfrom").removeAttr("disabled");    
                $("#message").html("");      
            }
       else {              
                $("#datefilterfrom").attr("disabled", "disabled");  
                $("#message").append(error_message);      
            }         
       
        });
  
    // Set the min attribute of datePicker2 to the value of datePicker1
    $('#datePickerId').change(function() {
      var startDate = $(this).val();
      $('#datefilterfrom').attr('min', startDate);
    });
  
    // Filter rows based on datePicker1 and datePicker2
    $('.datepicker').change(function() {
      var from = $('#datePickerId').val();
      var to = $('#datefilterfrom').val();
  
      if (!from && !to) { // no value for from and to
        return;
      }
  
      from = from || '1970-01-01'; // default from to a old date if it is not set
      to = to || '2999-12-31';
  
      var dateFrom = moment(from);
      var dateTo = moment(to);
  
      $('#testTable tr').each(function(i, tr) {
        var val = $(tr).find("td:nth-child(3)").text();
        var dateVal = moment(val, "DD/MM/YYYY");
        var visible = (dateVal.isBetween(dateFrom, dateTo, null, [])) ? "" : "none"; // [] for inclusive
        $(tr).css('display', visible);
      });
    });
  };
  