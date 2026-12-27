/**
 * Close button of the message shown to editors when a map has no valid record
 */
document.querySelectorAll('.osmalert .closebtn').forEach((button) => {
  button.addEventListener('click', () => button.parentElement.remove());
});
