  -- Update chat_groups table to add avatar column
ALTER TABLE chat_groups ADD COLUMN avatar VARCHAR(255) NULL AFTER group_name;

-- Update existing groups with default avatars
UPDATE chat_groups SET avatar = NULL;

-- Sample SQL to update a group's avatar
-- UPDATE chat_groups SET avatar = 'uploads/groups/group_avatar_1.jpg' WHERE id = 1;

-- Create directory for group avatars if it doesn't exist
-- Note: This won't run in SQL, you'll need to create the directory manually or via PHP
-- mkdir -p uploads/groups 