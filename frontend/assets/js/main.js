// Gestion du menu de navigation mobile

const menuBtn = document.querySelector(".menu-btn");
const nav = document.getElementById("nav-principale");

if (menuBtn && nav) {

    menuBtn.addEventListener("click", () => {

        const ouvert = nav.classList.toggle("ouvert");

        menuBtn.setAttribute("aria-expanded", ouvert);

    });

}