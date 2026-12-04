<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home Page</title>
    <link rel="stylesheet" type="text/css" href="../assets/style/color.css">
    <link rel="stylesheet" type="text/css" href="../assets/style/homePage_client.css">
</head>
<body>
    <div class="container">
        <h1>Upcoming Events</h1>
        <div class="events-grid">
            <?php
                $eventsFile = __DIR__ . '/../data/upcomingEvents.json';
                $eventsJson = file_get_contents($eventsFile);
                $events = json_decode($eventsJson, true);
                
                // Format date for display
                function format_date($dateStr) {
                    $date = DateTimeImmutable::createFromFormat('!M j, Y', $dateStr);
                    if ($date !== false && $date->format('M j, Y') === $dateStr) {
                        return $date->format('M j, Y');
                    }
                    return $dateStr;
                }
                
                if ($events) {
                    // Sort events by date
                    usort($events, function ($a, $b) {
                        $dateA = DateTimeImmutable::createFromFormat('!M j, Y', $a['date'] ?? '');
                        $dateB = DateTimeImmutable::createFromFormat('!M j, Y', $b['date'] ?? '');
                        
                        if ($dateA === false) $dateA = new DateTimeImmutable();
                        if ($dateB === false) $dateB = new DateTimeImmutable();
                        
                        return $dateA <=> $dateB;
                    });
                    
                    foreach ($events as $event) {
                        $image = htmlspecialchars($event['eventImage'] ?? '../downloads/default-bkg.png');
                        $title = htmlspecialchars($event['title'] ?? 'No Title');
                        $date = htmlspecialchars(format_date($event['date'] ?? ''));
                        $address = htmlspecialchars($event['address'] ?? 'No Address');
                        $description = htmlspecialchars($event['description'] ?? 'No Description');
                        $website = htmlspecialchars($event['website'] ?? 'No Website');
                        ?>
                        <div class="event-card">
                            <div class="event-image">
                                <img src="<?= $image ?>" alt="<?= $title ?>">
                            </div>
                            <div class="event-content">
                                <h2 class="event-title"><?= $title ?></h2>
                                <p class="event-date"><?= $date ?></p>
                                <p class="event-address"><?= $address ?></p>
                                <p class="event-description"><?= $description ?></p>
                                <p class="event-website"><?= $website ?></p>
                                <button class="volunteer-btn">Send volunteer request</button>
                            </div>
                        </div>
                        <?php
                    }
                }
            ?>
        </div>
    </div>
</body>
</html>