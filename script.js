// script.js

// Carousel script
let slideIndex = 0;
const slides = document.querySelectorAll(".carousel img");

function showSlides() {
    for(let i = 0; i < slides.length; i++) {
        slides[i].classList.remove("active");
    }
    slideIndex++;
    if(slideIndex > slides.length) slideIndex = 1;
    slides[slideIndex - 1].classList.add("active");
    setTimeout(showSlides, 4000);
}

document.addEventListener("DOMContentLoaded", function() {
    if(slides.length > 0) {
        showSlides();
    }
});

// Show/Hide Forms with functionality enhancements
function showBuyForm() {
    document.getElementById('buyForm').style.display = 'block';
    document.getElementById('sellForm').style.display = 'none';
    clearResults();
    scrollToForm('buyForm');
}

function showSellForm() {
    document.getElementById('sellForm').style.display = 'block';
    document.getElementById('buyForm').style.display = 'none';
    clearResults();
    scrollToForm('sellForm');
}

function clearResults() {
    const resultsDiv = document.getElementById("carResults");
    if(resultsDiv) {
        resultsDiv.innerHTML = "";
    }
}

function scrollToForm(formId) {
    const form = document.getElementById(formId);
    if(form) {
        form.scrollIntoView({behavior: 'smooth'});
    }
}

// Dummy car data for first hand and second hand
const dummyFirstHandCars = [
    {id: 1, make: "Toyota", model: "Camry", type: "Sedan", transmission: "Automatic", price: 30000, image: "images/car1.jpg"},
    {id: 2, make: "Honda", model: "Civic", type: "Sedan", transmission: "Manual", price: 27000, image: "images/car2.jpg"},
    {id: 3, make: "Ford", model: "Explorer", type: "SUV", transmission: "Automatic", price: 40000, image: "images/car3.jpg"},
];

const dummySecondHandCars = [
    {id: 101, make: "Volkswagen", model: "Golf", year: 2018, type: "Hatchback", transmission: "Manual", price: 15000, image: "images/car4.jpg"},
    {id: 102, make: "Hyundai", model: "i20", year: 2017, type: "Hatchback", transmission: "Automatic", price: 14000, image: "images/car5.jpg"},
    {id: 103, make: "BMW", model: "X5", year: 2016, type: "SUV", transmission: "Automatic", price: 35000, image: "images/car6.jpg"},
];

function createCarCard(car) {
    const card = document.createElement("div");
    card.className = "car-card";

    const img = document.createElement("img");
    img.src = car.image || "images/car1.jpg";
    img.alt = car.make + " " + car.model;

    const info = document.createElement("div");
    info.className = "car-info";

    let details = `<strong>${car.make} ${car.model}</strong><br>`;
    if(car.year) {
        details += `Year: ${car.year}<br>`;
    }
    details += `Type: ${car.type}<br>Transmission: ${car.transmission}<br>Price: $${car.price}`;

    info.innerHTML = details;

    card.appendChild(img);
    card.appendChild(info);

    return card;
}

function filterCars(condition, budget, carType, transmission) {
    let filtered = [];

    // Combine dummy cars based on condition
    if(condition === "firstHand") {
        filtered = dummyFirstHandCars;
    } else if(condition === "secondHand") {
        filtered = dummySecondHandCars;
    } else {
        filtered = dummyFirstHandCars.concat(dummySecondHandCars);
    }

    // Filter by budget
    if(budget) {
        budget = parseInt(budget);
        filtered = filtered.filter(c => c.price <= budget);
    }
    // Filter by car type
    if(carType) {
        filtered = filtered.filter(c => c.type.toLowerCase() === carType.toLowerCase());
    }
    // Filter by transmission
    if(transmission) {
        filtered = filtered.filter(c => c.transmission.toLowerCase() === transmission.toLowerCase());
    }

    return filtered;
}

document.getElementById("buyCarForm")?.addEventListener("submit", function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const condition = formData.get("condition");
    const budget = formData.get("budget");
    const carType = formData.get("carType");
    const transmission = formData.get("transmission");

    if(!condition) {
        alert("Please select car condition (First Hand, Second Hand, or Both).");
        return;
    }

    let resultsDiv = document.getElementById("carResults");
    if(!resultsDiv) {
        resultsDiv = document.createElement("div");
        resultsDiv.id = "carResults";
        this.parentNode.appendChild(resultsDiv);
    }

    resultsDiv.innerHTML = "<h3>Matching Cars</h3>";

    // Query second hand cars also from server, fetch from PHP backend for new second hand cars
    fetch('fetch_second_hand.php')
    .then(response => response.json())
    .then(secondHandCarsFromServer => {
        const allSecondHand = dummySecondHandCars.concat(secondHandCarsFromServer);
        const allFirstHand = dummyFirstHandCars;

        let filtered = [];
        if(condition === "secondHand") {
            filtered = allSecondHand;
        } else if(condition === "firstHand") {
            filtered = allFirstHand;
        } else {
            filtered = allFirstHand.concat(allSecondHand);
        }

        // Apply filters
        if(budget) {
            filtered = filtered.filter(c => c.price <= budget);
        }
        if(carType) {
            filtered = filtered.filter(c => c.type.toLowerCase() === carType.toLowerCase());
        }
        if(transmission) {
            filtered = filtered.filter(c => c.transmission.toLowerCase() === transmission.toLowerCase());
        }

        if(filtered.length === 0) {
            resultsDiv.innerHTML += "<p>No cars found matching your criteria.</p>";
        } else {
            filtered.forEach(car => {
                resultsDiv.appendChild(createCarCard(car));
            });
        }
    })
    .catch(err => {
        console.error("Error fetching second hand cars", err);
        // fallback: just use dummy data    
        const filtered = filterCars(condition, budget, carType, transmission);
        if(filtered.length === 0) {
            resultsDiv.innerHTML += "<p>No cars found matching your criteria.</p>";
        } else {
            filtered.forEach(car => {
                resultsDiv.appendChild(createCarCard(car));
            });
        }
    });
});

document.getElementById("sellCarForm")?.addEventListener("submit", function(e) {
    e.preventDefault();

    const formData = new FormData(this);

    // Send data to backend to store in DB
    fetch('sell_car.php', {
        method: 'POST',
        body: formData
    })
    .then(resp => resp.json())
    .then(data => {
        if(data.success) {
            alert("Car details submitted successfully!");
            this.reset();
        } else {
            alert("Failed to submit car details: " + data.message);
        }
    })
    .catch(err => {
        alert("Error submitting car details.");
        console.error(err);
    });
});
