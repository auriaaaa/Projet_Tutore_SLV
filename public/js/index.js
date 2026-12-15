const toggle = document.getElementById("btn-menu-mobile");
const menu = document.getElementById("menu");

function setMenu(ouvert) {
  menu.classList.toggle("ouvert", ouvert);
  toggle.setAttribute("aria-expanded", ouvert);
}

toggle.addEventListener("click", () =>
  setMenu(!menu.classList.contains("ouvert")),
);

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") setMenu(false);
});
