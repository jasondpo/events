// Handles the dynamic loading and display of FAQs based on user input and selection.
const jccofaqInput = document.getElementById("jccofaqInput");
const mvfaqList = document.getElementById("mvfaqList");
const answerContainer = document.getElementById("ans-to-question");
const faqFiles = {
    auto: "data/mvfaq.json",
    elections: "data/electionsfaq.json",
    legal: "data/legalRecordsfaq.json",
    other: "data/otherfaq.json"
};
const categoryRadios = document.querySelectorAll('input[name="jcco"]');

let currentFaqs = [];
let loadRequestId = 0;

categoryRadios.forEach(radio => {
    radio.addEventListener("change", async function() {
        const requestId = ++loadRequestId;
        const selectedCategory = this.value;
        const selectedFiles = selectedCategory === "all"
            ? [...new Set(Object.values(faqFiles))]
            : faqFiles[selectedCategory]
                ? [faqFiles[selectedCategory]]
                : [];
        currentFaqs = [];
        mvfaqList.replaceChildren();
        answerContainer.innerHTML = "";
        jccofaqInput.value = "";

        if (selectedFiles.length === 0) {
            return;
        }

        try {
            const faqGroups = await Promise.all(selectedFiles.map(async faqFile => {
                const response = await fetch(faqFile);
                if (!response.ok) {
                    throw new Error(`Request for ${faqFile} failed with status ${response.status}`);
                }

                const faqs = await response.json();
                if (!Array.isArray(faqs)) {
                    throw new TypeError(`${faqFile} must contain an array of FAQs`);
                }
                return faqs;
            }));
            if (requestId === loadRequestId) {
                currentFaqs = faqGroups.flat();
            }
        } catch (error) {
            if (requestId === loadRequestId) {
                answerContainer.textContent = "Unable to load FAQ data.";
                console.error(`Failed to load FAQ data for ${selectedCategory}:`, error);
            }
        }
    });
});

jccofaqInput.addEventListener("input", function() {
    const value = this.value.toLowerCase();
    mvfaqList.replaceChildren();
    currentFaqs.forEach(mvfaq => {
        if (mvfaq.question.toLowerCase().includes(value)) {
            const option = document.createElement("option");
            option.value = mvfaq.question;
            mvfaqList.appendChild(option);
        }
    });
});

// Automatically update the category name based on the selected radio button.
const categoryName = document.querySelector(".category-name");
categoryRadios.forEach(radio => {
    radio.addEventListener("change", function() {
        categoryName.textContent = " "+this.nextElementSibling.textContent;
    });
});

// Place the answer in the container below the input field.
jccofaqInput.addEventListener("change", function() {
    const selectedQuestion = this.value;
    const faq = currentFaqs.find(mvfaq => mvfaq.question === selectedQuestion);
    if (faq) {
        answerContainer.innerHTML = faq.answer;
    } else {
        answerContainer.innerHTML = "";
    }
});

// Handles the opening and closing of the filter drawer.
const filterBtn = document.querySelector(".filter-btn");
const drawer = document.querySelector(".drawer");

filterBtn.addEventListener("click", function() {
    drawer.classList.toggle("open");
});

const closeBtn = document.querySelector(".close-btn");
closeBtn.addEventListener("click", function() {
    drawer.classList.remove("open");
});

// Close the drawer when clicking outside of it.
document.addEventListener("click", function(event) {
    if (!drawer.contains(event.target) && !filterBtn.contains(event.target)) {
        drawer.classList.remove("open");
    }
});

// Handles the header scroll-up effect.
let lastScrollTop = 0;
const headerContainer = document.querySelector(".header-container");
window.addEventListener("scroll", function() {
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
    if (scrollTop > lastScrollTop) {
        headerContainer.classList.add("header-container-scroll-up");
    } else {
        headerContainer.classList.remove("header-container-scroll-up");
    }
    lastScrollTop = scrollTop;
});

// Handles the word highlighter input. Maintain the HTML tags while highlighting words.
const wordHighlighterInput = document.querySelector(".word-highlighter-bar-container input");
wordHighlighterInput.addEventListener("input", function() {
    const value = this.value.toLowerCase();
    const answerText = answerContainer.textContent.toLowerCase();
    if (value && answerText.includes(value)) {
        const regex = new RegExp(`(${value})`, "gi");
        answerContainer.innerHTML = answerContainer.textContent.replace(regex, "<mark>$1</mark>");
    } else {
        answerContainer.innerHTML = answerContainer.textContent;
    }
});

