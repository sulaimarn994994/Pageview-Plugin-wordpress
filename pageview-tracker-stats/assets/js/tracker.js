/**
 * Frontend Pageview Tracker.
 * 
 * Tracks views using the WordPress REST API to bypass page caching plugins.
 * Utilizes sessionStorage to prevent inflating views from page reloads.
 */
(function() {
    'use strict';

    // Verify configuration is loaded.
    if (typeof pvts_config === 'undefined' || !pvts_config.rest_url) {
        return;
    }

    const postId = pvts_config.post_id;

    // To prevent tracking hits from double-clicks or page reloads, 
    // verify if this page has already been tracked in the current session.
    const storageKey = 'pvts_view_tracked_' + postId;
    if (sessionStorage.getItem(storageKey)) {
        return;
    }

    // Wait for the browser to finish rendering to ensure a smooth user experience.
    window.addEventListener('DOMContentLoaded', function() {
        // Send asynchronously to the custom WordPress REST API endpoint.
        fetch(pvts_config.rest_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': pvts_config.nonce
            },
            body: JSON.stringify({
                post_id: postId
            })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not OK');
            }
            return response.json();
        })
        .then(data => {
            if (data && data.success) {
                // Save session marker to avoid duplicate hits on reload.
                sessionStorage.setItem(storageKey, '1');
            }
        })
        .catch(error => {
            // Silently fail in production to avoid console noise for visitors.
            console.debug('Pageview tracking skipped:', error.message);
        });
    });
})();
