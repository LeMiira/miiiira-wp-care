jQuery(document).ready(function($) {
  // Tabs switching
  $('.miiiira-tab-btn').on('click', function(e) {
    e.preventDefault();
    var target = $(this).data('target');
    
    $('.miiiira-tab-btn').removeClass('active');
    $(this).addClass('active');
    
    $('.miiiira-tab-pane').removeClass('active');
    $('#' + target).addClass('active');
  });

  // Dynamic AJAX check for Miiiira remote key connection if available
  $('#miiiira-test-connection').on('click', function(e) {
    e.preventDefault();
    var $btn = $(this);
    var originalText = $btn.text();
    $btn.text('Testing Connection...').prop('disabled', true);

    $.post(ajaxurl, {
      action: 'miiiira_test_api_key_connection',
      _ajax_nonce: $('#_wpnonce').val()
    }, function(response) {
      if (response.success) {
        alert('Successfully connected to Miiiira Platform!');
      } else {
        alert('Connection error: ' + response.data.message);
      }
      $btn.text(originalText).prop('disabled', false);
    }).fail(function() {
      alert('Communication crash. Check standard core parameters.');
      $btn.text(originalText).prop('disabled', false);
    });
  });
});
