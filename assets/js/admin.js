document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('boat-booking-calendar-view');
    if (calendarEl) {
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'timeGridWeek',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            events: {
                url: bbc_admin.ajax_url,
                method: 'GET',
                extraParams: {
                    action: 'bbc_get_calendar_events',
                    nonce: bbc_admin.nonce
                },
                failure: function() {
                    alert('there was an error while fetching events!');
                }
            },
            eventTimeFormat: { // like '14:30:00'
                hour: '2-digit',
                minute: '2-digit',
                meridiem: false
            }
        });
        calendar.render();
    }
});
