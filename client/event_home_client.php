<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Home</title>
</head>

    <style>
        body{
            font-family:system-ui,sans-serif;
            margin:0;
            background:#f4f5f7;
            color:#222;
        }
        .container {
            max-width: 700px;
            box-sizing: border-box;
            margin: 0 auto;
            padding: 20px;
        }
        img {
            width: 100%;
            height: auto;
        }
        .image-container {
            display: flex;
            position: relative;
            justify-content: center;
            align-items: center;
            margin-bottom: 20px;
            max-width: 700px;
            margin: 0 auto;
            overflow: hidden;
            border-radius: 8px;
            max-height: 400px;
        }
        .event-container {
            margin-bottom: 40px;
            border: 1px solid #ccc;
            padding: 20px;
            border-radius: 8px;
        }
        .event-details {
            text-align: left;
            margin-top: 10px;
            line-height: 1.6;
            color: #333;
        }
        .event-link {
            display: block;
            position: absolute;
            top: 10px;
            right: 10px;
            margin-bottom: 10px;
            font-weight: bold;
        }
        .volunteer-request {
            margin-right: 10px;
            padding: 10px 20px;
            width: 100%;
            margin-bottom: 20px;
            border: none;
            border-radius: 4px;
            background-color: #007bff;
            color: #fff;
            cursor: pointer;
        }
        .see-enlisted {
            margin-right: 10px;
            padding: 10px 20px;
            width: 100%;
            margin-bottom: 10px;
            border: none;
            border-radius: 4px;
            border: 1px solid #007bff;
            color: #007bff;
            cursor: pointer;
        }
        .volunteer-request:hover {
            background-color: #0056b3;
        }
        .see-enlisted:hover {
            background-color: #007bff;
            color: #fff;
        }
    </style>

<body>
    <div class="container" id="eventsContainer">
        <!-- Events will be populated here by JavaScript -->
    </div>

    <script>
        // Fetch and populate events from upcomingEvents.json
        async function loadEvents() {
            try {
                const response = await fetch('../data/upcomingEvents.json');
                const events = await response.json();
                const container = document.getElementById('eventsContainer');
                
                // Clear existing content
                container.innerHTML = '';
                
                // Create event containers for each event
                events.forEach(event => {
                    const eventDiv = document.createElement('div');
                    eventDiv.className = 'event-container';
                    
                    eventDiv.innerHTML = `
                        <div class="image-container">
                            <span class="event-link">Link: <a href="${event.website || '#'}" target="_blank">${event.website || 'Event Link'}</a></span>
                            <img src="${event.eventImage || '../downloads/default-bkg.png'}" alt="Event Image">
                        </div>
                        <div class="event-details">
                            <h2>${event.title}</h2>
                            <p>When: ${event.date} | ${event.time}</p>
                            <p>Location: ${event.location}</p>
                            <p>Description: ${event.description}</p>
                            
                            <button class="volunteer-request">Send Volunteer Request</button>
                            <button class="see-enlisted">See Enlistee List</button>
                        </div>
                    `;
                    
                    container.appendChild(eventDiv);
                });
            } catch (error) {
                console.error('Error loading events:', error);
                document.getElementById('eventsContainer').innerHTML = '<p>Error loading events. Please try again later.</p>';
            }
        }
        
        // Load events when page loads
        document.addEventListener('DOMContentLoaded', loadEvents);
    </script>
</body>
</html>