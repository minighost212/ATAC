/**
 * Chat Helper Functions for Avatar Display
 * 
 * These functions help manage the display of user avatars in chat messages.
 * If a user has an avatar, it will be displayed. Otherwise, it falls back
 * to showing the first letter of their username in a colored circle.
 */

/**
 * Gets a display element for a user's avatar
 * @param {string} avatar - The avatar path or URL (can be null)
 * @param {string} username - The username
 * @param {string} [size=40] - Size of avatar in pixels
 * @param {boolean} [useImage=true] - Whether to attempt loading an image or just use letter
 * @returns {string} HTML for avatar display
 */
function getUserAvatarHTML(avatar, username, size = 40, useImage = true) {
    const avatarLetter = username ? username.charAt(0).toUpperCase() : 'U';
    const colorIndex = Math.abs(hashCode(username || 'User')) % avatarColors.length;
    const bgColor = avatarColors[colorIndex];
    
    // If avatar path is empty or 'null' or useImage is false, return letter avatar
    if (!avatar || avatar === 'null' || avatar === 'NULL' || !useImage) {
        return `<div class="message-avatar" style="width: ${size}px; height: ${size}px; background-color: ${bgColor};">${avatarLetter}</div>`;
    }
    
    // Try to use avatar image with fallback to letter if image fails to load
    return `
        <div class="avatar-container" style="width: ${size}px; height: ${size}px; position: relative;">
            <img 
                src="${getAvatarURL(avatar)}" 
                class="message-avatar"
                style="width: ${size}px; height: ${size}px; position: absolute; left: 0; top: 0;" 
                alt="${username || 'User'}"
                title="${username || 'User'}"
                onerror="this.style.display='none'; this.parentNode.innerHTML = '<div class=\\'message-avatar\\' style=\\'width: ${size}px; height: ${size}px; background-color: ${bgColor};\\' title=\\'${username || 'User'}\\'>${avatarLetter}</div>';"
            >
        </div>
    `;
}

/**
 * Gets a display element for a group's avatar
 * @param {string} avatar - The group avatar path or URL (can be null)
 * @param {string} groupName - The group name
 * @param {string} [size=40] - Size of avatar in pixels
 * @returns {string} HTML for group avatar display
 */
function getGroupAvatarHTML(avatar, groupName, size = 40) {
    const avatarLetter = groupName ? groupName.charAt(0).toUpperCase() : 'G';
    const colorIndex = Math.abs(hashCode(groupName || 'Group')) % groupColors.length;
    const bgColor = groupColors[colorIndex];
    
    // If avatar path is empty or 'null', return letter avatar
    if (!avatar || avatar === 'null' || avatar === 'NULL') {
        return `<div class="group-avatar" style="width: ${size}px; height: ${size}px; background-color: ${bgColor}; display: flex; align-items: center; justify-content: center; border-radius: 50%; color: white; font-weight: 600;">${avatarLetter}</div>`;
    }
    
    // Try to use avatar image with fallback to letter if image fails to load
    return `
        <div class="avatar-container" style="width: ${size}px; height: ${size}px; position: relative;">
            <img 
                src="${getGroupAvatarURL(avatar)}" 
                class="group-avatar"
                style="width: ${size}px; height: ${size}px; position: absolute; left: 0; top: 0; border-radius: 50%; object-fit: cover;" 
                alt="${groupName || 'Group'}"
                title="${groupName || 'Group'}"
                onerror="this.style.display='none'; this.parentNode.innerHTML = '<div class=\\'group-avatar\\' style=\\'width: ${size}px; height: ${size}px; background-color: ${bgColor}; display: flex; align-items: center; justify-content: center; border-radius: 50%; color: white; font-weight: 600;\\' title=\\'${groupName || 'Group'}\\'>${avatarLetter}</div>';"
            >
        </div>
    `;
}

/**
 * Processes the avatar URL to find the correct path
 * @param {string} avatar - The avatar path from database
 * @returns {string} Corrected avatar URL
 */
function getAvatarURL(avatar) {
    if (!avatar) return '';
    
    // If it's already a full URL
    if (avatar.startsWith('http://') || avatar.startsWith('https://')) {
        return avatar;
    }
    
    // Handle relative paths
    if (avatar.startsWith('../')) {
        return avatar;
    } else if (avatar.startsWith('uploads/')) {
        return '../' + avatar;
    } else {
        return avatar;
    }
}

/**
 * Processes the group avatar URL to find the correct path
 * @param {string} avatar - The group avatar path from database
 * @returns {string} Corrected avatar URL
 */
function getGroupAvatarURL(avatar) {
    return getAvatarURL(avatar); // Reuse the same logic for now
}

/**
 * Simple string hash function to generate consistent colors for users
 * @param {string} str - String to hash
 * @returns {number} Hash value
 */
function hashCode(str) {
    let hash = 0;
    for (let i = 0; i < str.length; i++) {
        hash = ((hash << 5) - hash) + str.charCodeAt(i);
        hash |= 0; // Convert to 32bit integer
    }
    return hash;
}

/**
 * Array of pleasant background colors for letter avatars
 */
const avatarColors = [
    '#4f46e5', // indigo
    '#06b6d4', // cyan
    '#10b981', // emerald
    '#f59e0b', // amber
    '#ef4444', // red
    '#8b5cf6', // purple
    '#ec4899', // pink
    '#14b8a6', // teal
    '#6366f1', // indigo
    '#8b5cf6', // violet
    '#d946ef', // fuchsia
    '#f43f5e', // rose
    '#0ea5e9', // sky
    '#22c55e', // green
]; 

/**
 * Array of pleasant background colors for group letter avatars
 * Using slightly different colors than users for visual distinction
 */
const groupColors = [
    '#4338ca', // deeper indigo
    '#0891b2', // darker cyan
    '#047857', // darker emerald
    '#d97706', // darker amber
    '#b91c1c', // darker red
    '#7c3aed', // vibrant purple
    '#db2777', // deeper pink
    '#0d9488', // darker teal
    '#4f46e5', // indigo
    '#6d28d9', // deeper violet
    '#c026d3', // deeper fuchsia
    '#e11d48', // deeper rose
    '#0284c7', // darker sky
    '#15803d', // darker green
];

/**
 * Updates a group's avatar in the UI without requiring a page reload
 * @param {number} groupId - The ID of the group to update
 * @param {string} avatarUrl - The new avatar URL
 * @param {string} groupName - The name of the group
 */
function updateGroupAvatarInUI(groupId, avatarUrl, groupName) {
    const groupItems = document.querySelectorAll(`.chat-group-item[data-group-id="${groupId}"]`);
    
    groupItems.forEach(groupItem => {
        const avatarContainer = groupItem.querySelector('.group-avatar-container');
        if (avatarContainer) {
            avatarContainer.innerHTML = getGroupAvatarHTML(avatarUrl, groupName, 40);
        }
    });
    
    // Also update in active chat if this group is currently open
    if (window.currentChatGroupId && window.currentChatGroupId == groupId) {
        const headerAvatar = document.querySelector('#chatGroupAvatar');
        if (headerAvatar) {
            headerAvatar.innerHTML = getGroupAvatarHTML(avatarUrl, groupName, 38);
        }
    }
} 