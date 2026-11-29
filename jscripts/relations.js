$(document).ready(function () {
    $('.relations-textarea').each(function () {
        const textarea = $(this);
        const counter = textarea.next('.relations-counter')
                                .find('.relations-count');

        function updateCounter() {
            counter.text(textarea.val().length);
        }

        textarea.on('input', updateCounter);
        updateCounter();
    });
});

function openRela(evt, relations) {
  var i, tabcontent, tablinks;
  tabcontent = document.getElementsByClassName("tabcontent");
  for (i = 0; i < tabcontent.length; i++) {
    tabcontent[i].style.display = "none";
  }
  tablinks = document.getElementsByClassName("tablinks");
  for (i = 0; i < tablinks.length; i++) {
    tablinks[i].className = tablinks[i].className.replace(" active", "");
  }
  document.getElementById(relations).style.display = "block";
  evt.currentTarget.className += " active";
}

// Get the element with id="defaultOpen" and click on it
document.getElementById("defaultOpen").click();