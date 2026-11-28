
import Alpine from "alpinejs";
import advisorChat from "./components/advisor-chat";
import themeToggle from "./components/theme-toggle";
import transactionsPage from "./components/transactions-page";

Alpine.data("advisorChat", advisorChat);
Alpine.data("themeToggle", themeToggle);
Alpine.data("transactionsPage", transactionsPage);

window.Alpine = Alpine;
Alpine.start();
