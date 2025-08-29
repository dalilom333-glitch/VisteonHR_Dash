// Get references to the HTML elements
const newEmployeesInput = document.getElementById('new-employees');
const addButton = document.getElementById('add-btn');
const totalCountDisplay = document.getElementById('total-count');

// Initialize the total count
let totalCount = 0;

// Add a click event listener to the button
addButton.addEventListener('click', () => {
    // Get the value from the input field and convert it to an integer
    const employeesToAdd = parseInt(newEmployeesInput.value);

    // Check if the input is a valid positive number
    if (!isNaN(employeesToAdd) && employeesToAdd > 0) {
        // Add the new employees to the total count
        totalCount += employeesToAdd;

        // Update the text content of the display span
        totalCountDisplay.textContent = totalCount;

        // Optional: Reset the input field to zero after adding
        newEmployeesInput.value = 0;
    } else {
        alert("Please enter a valid number greater than 0.");
    }
});