<?php
    // Choices shared by two files:
    //   settings.php      uses them to BUILD the dropdowns and rows
    //   save-settings.php uses them to CHECK what was submitted (allowlists)
    // Change a list here and both files stay in sync.

    // Time zone dropdown (value => label)
    $timezones = [
        "America/New_York"    => "Eastern (New York)",
        "America/Chicago"     => "Central (Chicago)",
        "America/Denver"      => "Mountain (Denver)",
        "America/Phoenix"     => "Mountain, no daylight saving (Phoenix)",
        "America/Los_Angeles" => "Pacific (Los Angeles)",
        "America/Anchorage"   => "Alaska (Anchorage)",
        "Pacific/Honolulu"    => "Hawaii (Honolulu)",
    ];

    // Background dropdown (value => label)
    $backgrounds = [
        "black" => "Black", "charcoal" => "Charcoal", "cream" => "Cream",
        "blush" => "Blush", "white" => "White",
    ];

    // Perk icon dropdown (Bootstrap Icons name => label)
    $perkIcons = [
        "lightning-charge" => "Lightning", "stars" => "Stars",
        "megaphone" => "Megaphone",        "gift" => "Gift",
        "box-seam" => "Package",           "heart" => "Heart",
        "camera" => "Camera",              "people" => "People",
    ];

    // "Where to follow you" rows (platform => label)
    $linkPlatforms = [
        "instagram" => "Instagram", "tiktok" => "TikTok", "youtube" => "YouTube",
        "facebook" => "Facebook",   "threads" => "Threads",
    ];

    // Point value boxes (matches the platform list in the database)
    $pointPlatforms = ["instagram", "tiktok", "youtube", "facebook", "threads", "substack"];

    // Retention dropdown
    $retentionYears = [1, 2, 3];

    // Reward type dropdown (these are the exact words saved in rewards.type)
    $rewardTypes = ["Product", "Bundle", "Store credit"];

    // How many empty "add a reward" rows the Settings page shows
    $newRewardRows = 2;