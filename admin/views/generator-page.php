<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <div class="automuse-generator-container">

        <div id="automuse-notices"></div>

        <!-- Tabbed Navigation -->
        <div class="automuse-tabs">
            <button class="automuse-tab active" data-tab="config">Content Configuration</button>
            <button class="automuse-tab" data-tab="schedule">Schedules</button>
            <button class="automuse-tab" data-tab="users">Users</button>
            <button class="automuse-tab" data-tab="comments">Comments</button>
            <button class="automuse-tab" data-tab="generate">Manual Content Generation</button>
        </div>

        <!-- Config Tab -->
        <div id="automuse-tab-config" class="automuse-tab-content active">

            <!-- Config Management -->
            <div class="automuse-card">
                <h2>💾 Saved Configurations</h2>
                <div class="automuse-tier-notice" id="automuse-config-tier-notice"></div>

                <!-- Premium Tier Instructions -->
                <div id="automuse-config-instructions" style="display: none; padding: 15px; background: #f0f6fc; border-left: 4px solid #00a32a; margin-bottom: 20px;">
                    <p style="margin: 0 0 10px 0;"><strong>📚 Managing Multiple Configurations</strong></p>
                    <div style="margin-left: 15px;">
                        <p style="margin: 5px 0;"><strong>To create a new config:</strong></p>
                        <ol style="margin: 5px 0 10px 20px;">
                            <li>Click the <strong>"New"</strong> button (clears everything)</li>
                            <li>Fill in name, adverbs, nouns, and realms</li>
                            <li>Click <strong>"Save"</strong></li>
                        </ol>

                        <p style="margin: 5px 0;"><strong>To edit an existing config:</strong></p>
                        <ol style="margin: 5px 0 10px 20px;">
                            <li>Select from dropdown</li>
                            <li>Click <strong>"Load"</strong></li>
                            <li>Make your changes</li>
                            <li>Click <strong>"Save"</strong></li>
                        </ol>

                        <p style="margin: 5px 0;"><strong>⚠️ Important:</strong> To create another config after loading one, click <strong>"New"</strong> first! Otherwise your changes will update the loaded config.</p>
                    </div>
                </div>

                <div id="automuse-no-configs-message" style="display: none; padding: 20px; background: #f0f6fc; border-left: 4px solid #2271b1; margin-bottom: 20px;">
                    <p style="margin: 0 0 10px 0;"><strong>👋 Welcome! You don't have any saved configurations yet.</strong></p>
                    <p style="margin: 0 0 15px 0;">Get started by loading a sample configuration with example content, or create your own from scratch.</p>
                    <button type="button" class="button button-primary" id="automuse-load-sample">📋 Load Sample Configuration</button>
                </div>

                <div style="padding: 15px; background: #fff3cd; border-left: 4px solid #ffc107; margin-bottom: 20px; border-radius: 3px;">
                    <p style="margin: 0 0 10px 0;"><strong>💡 Pro Tip: Upload JSON Configurations</strong></p>
                    <p style="margin: 0 0 10px 0; font-size: 13px;">
                        If you have a large configuration with many items, you can upload it as a JSON file instead of manually entering each item.
                        <a href="<?php echo esc_url(plugins_url('sample-config.json', dirname(dirname(__FILE__)))); ?>" target="_blank" style="color: #0073aa; text-decoration: underline;">View sample JSON format</a>
                    </p>
                    <p style="margin: 0; font-size: 13px;">
                        <strong>Limits:</strong>
                        • Max file size: 500KB
                        • Free tier: 1 realm
                        • Premium tier: Unlimited realms
                    </p>
                </div>

                <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 15px;">
                    <label for="automuse-config-select" style="margin: 0;">Config:</label>
                    <select id="automuse-config-select" style="min-width: 250px;">
                        <option value="">-- Select Configuration --</option>
                    </select>
                    <button type="button" class="button button-secondary" id="automuse-new-config">New</button>
                    <button type="button" class="button button-primary" id="automuse-save-config">Save</button>
                    <button type="button" class="button" id="automuse-delete-config">Delete</button>
                    <button type="button" class="button button-secondary" id="automuse-upload-json">📤 Upload JSON</button>
                    <input type="file" id="automuse-json-file-input" accept=".json,application/json" style="display: none;" />
                </div>

                <div id="automuse-config-form">
                    <label for="automuse-config-name">Configuration Name:</label>
                    <input type="text" id="automuse-config-name" class="regular-text" placeholder="My Blog Template" />

                    <label for="automuse-config-desc" style="margin-top: 10px; display: block;">Description (optional):</label>
                    <input type="text" id="automuse-config-desc" class="regular-text" placeholder="Tech-focused content generation" />

                    <label style="margin-top: 10px; display: block;">
                        <input type="checkbox" id="automuse-config-default" />
                        Set as default configuration
                    </label>
                </div>
            </div>

            <!-- Content Schema Builder -->
            <div class="automuse-card">
                <h2>📝 Content Schema</h2>

                <!-- Adverbs -->
                <div class="automuse-input-group">
                    <h3>Adverbs</h3>
                    <p class="description">Descriptive words to enhance your content</p>
                    <div class="automuse-tag-list" id="automuse-adverbs-list"></div>
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <input type="text" id="automuse-adverb-input" class="regular-text" placeholder="Enter adverb" />
                        <button type="button" class="button" id="automuse-add-adverb">+ Add</button>
                    </div>
                </div>

                <!-- Nouns -->
                <div class="automuse-input-group">
                    <h3>Nouns</h3>
                    <p class="description">Key topics and subjects for your content</p>
                    <div class="automuse-tag-list" id="automuse-nouns-list"></div>
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <input type="text" id="automuse-noun-input" class="regular-text" placeholder="Enter noun" />
                        <button type="button" class="button" id="automuse-add-noun">+ Add</button>
                    </div>
                </div>

                <!-- Realms -->
                <div class="automuse-input-group">
                    <h3>Content Realms</h3>
                    <p class="description">Define content domains with AI subjects, WordPress categories/tags, and image searches</p>
                    <div class="automuse-tier-notice" id="automuse-realm-tier-notice"></div>
                    <div id="automuse-realms-container"></div>
                    <div style="display: flex; gap: 10px; margin-top: 15px;" id="automuse-add-realm-controls">
                        <input type="text" id="automuse-realm-name-input" class="regular-text" placeholder="Realm name (e.g., 'tech', 'health')" />
                        <button type="button" class="button" id="automuse-add-realm">+ Add Realm</button>
                    </div>
                </div>
            </div>

        </div>

        <!-- Manual Generation Tab -->
        <div id="automuse-tab-generate" class="automuse-tab-content">

            <!-- Manual/Bulk Post Generation Card (Unified) -->
            <div class="automuse-card">
                <h2>📝 Manual Post Generation</h2>

                <div id="automuse-generate-locked" class="automuse-locked-feature">
                    <div class="automuse-lock-icon">🔒</div>
                    <h3>Manual Post Generation - Premium Feature</h3>
                    <p>Generate content on-demand whenever you need it</p>
                    <ul>
                        <li>Immediate content generation</li>
                        <li>Use any saved configuration</li>
                        <li>No waiting for schedules</li>
                        <li><strong>Premium:</strong> Generate up to 50 posts at once</li>
                    </ul>
                    <p><strong>Upgrade to Premium to unlock this feature</strong></p>
                </div>

                <div id="automuse-generate-content" style="display: none;">
                    <p id="automuse-generate-description">Generate posts on-demand using your saved configurations. Posts count toward your billing cycle usage limit.</p>

                    <label for="automuse-manual-config">Configuration:</label>
                    <select id="automuse-manual-config" class="regular-text">
                        <option value="">Select a configuration</option>
                    </select>

                    <div id="automuse-manual-no-config-notice" style="display: none; margin-top: 15px; padding: 10px; background: #fff3cd; border-left: 4px solid #ffc107; color: #856404;">
                        <strong>⚠️ No Configuration Selected</strong>
                        <p style="margin: 5px 0 0 0;">Please select a configuration from the dropdown above. If no configurations exist, <a href="#" onclick="jQuery('.automuse-tab').removeClass('active'); jQuery('.automuse-tab[data-tab=\'content-config\']').addClass('active'); jQuery('.tab-content').hide(); jQuery('#automuse-content-config').show(); return false;" style="color: #856404; text-decoration: underline;">create one in the Content Configuration tab</a>.</p>
                    </div>

                    <!-- Bulk count field - shown only for Premium tier -->
                    <div id="automuse-bulk-count-wrapper" style="margin-top: 15px; display: none;">
                        <label for="automuse-manual-count" style="display: block; margin-bottom: 5px;">
                            Number of posts:
                            <span style="font-weight: normal; color: #646970; font-size: 12px;">(Premium Feature - Max 10 at a time)</span>
                        </label>
                        <input type="number" id="automuse-manual-count" min="1" max="10" value="3" class="small-text" />
                        <p class="description" style="margin-top: 5px;">Generate multiple posts at once to save time.</p>
                    </div>

                    <div style="margin-top: 20px;">
                        <button type="button" class="button button-primary" id="automuse-manual-generate">Generate Post Now</button>
                        <span id="automuse-manual-limit-text" style="margin-left: 15px; color: #646970;"></span>
                    </div>
                    <div id="automuse-manual-gen-status" class="automuse-inline-status" style="display:none;"></div>

                    <div class="automuse-custom-article-section">
                        <div class="automuse-custom-article-header">
                            <h3>✍️ Custom Article</h3>
                            <p class="description">Write a one-off article using your own prompt instead of a saved config.</p>
                        </div>

                        <div id="automuse-custom-article-locked" class="automuse-locked-feature automuse-subfeature-lock">
                            <div class="automuse-lock-icon">🔒</div>
                            <h4>Custom Article — Premium Only</h4>
                            <p>Define the AI persona and article brief yourself, choose categories and tags, and publish directly.</p>
                            <p><strong>Upgrade to Premium to unlock this feature</strong></p>
                        </div>

                        <div id="automuse-custom-article-content" style="display: none;">
                            <div class="automuse-prompt-grid">
                                <div class="automuse-prompt-field">
                                    <label for="automuse-custom-system-role">System Role</label>
                                    <span class="automuse-field-hint">Define the AI's persona, expertise, tone, and any hard rules.</span>
                                    <textarea id="automuse-custom-system-role" class="automuse-prompt-textarea" rows="6" placeholder="e.g. You are a senior tech journalist writing for a B2B SaaS audience. Be direct, skip buzzwords, and back every claim with a concrete example."></textarea>
                                </div>
                                <div class="automuse-prompt-field">
                                    <label for="automuse-custom-user-role">User Role</label>
                                    <span class="automuse-field-hint">Describe the article: topic, audience, angle, and what to cover.</span>
                                    <textarea id="automuse-custom-user-role" class="automuse-prompt-textarea" rows="6" placeholder="e.g. Write a 1,000-word guide for founders explaining how to automate content publishing without losing their brand voice. Include a practical checklist."></textarea>
                                </div>
                            </div>

                            <div class="automuse-custom-taxonomy-grid">
                                <div class="automuse-taxonomy-field">
                                    <label for="automuse-custom-categories">Categories</label>
                                    <span class="automuse-field-hint">Select one or more. Hold Ctrl / ⌘ for multiple.</span>
                                    <select id="automuse-custom-categories" class="automuse-multi-select" multiple size="6"></select>
                                </div>
                                <div class="automuse-taxonomy-field">
                                    <label for="automuse-custom-tags">Tags</label>
                                    <span class="automuse-field-hint">Select topic tags to guide the article and label the post.</span>
                                    <select id="automuse-custom-tags" class="automuse-multi-select" multiple size="6"></select>
                                </div>
                            </div>

                            <div class="automuse-custom-article-actions">
                                <button type="button" class="button button-primary" id="automuse-custom-article-generate">Generate Custom Article</button>
                            </div>
                            <div id="automuse-custom-article-status" class="automuse-inline-status" style="display:none;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Manual Comment Generation Card -->
            <div class="automuse-card" style="margin-top: 20px;">
                <h2>💬 Manual Comment Generation</h2>

                <div id="automuse-manual-comments-locked" class="automuse-locked-feature">
                    <div class="automuse-lock-icon">🔒</div>
                    <h3>Manual Comment Generation - Premium Feature</h3>
                    <p>Generate engaging comments on your posts on-demand</p>
                    <ul>
                        <li>Generate comments instantly</li>
                        <li>Use generated AI users as commenters</li>
                        <li>Control comment count and sentiment</li>
                        <li>Test before scheduling automation</li>
                    </ul>
                    <p><strong>Upgrade to Premium to unlock this feature</strong></p>
                </div>

                <div id="automuse-manual-comments-content" style="display: none;">
                    <p>Generate AI comments using your generated users, subject to your account allowance and each article's shared Automuse comment cap (3–15, usually 3–5). Human comments do not count toward this cap.</p>

                    <div id="automuse-manual-comments-no-posts-warning" style="display: none; padding: 15px; background: #fcf3cf; border-left: 4px solid #dba617; margin: 15px 0;">
                        <p style="margin: 0;"><strong>⚠️ No Published Posts</strong></p>
                        <p style="margin: 10px 0 0 0;">You need to have at least one published post before generating comments. Comments are added to random published posts on your site.</p>
                    </div>

                    <div style="margin-top: 15px;">
                        <label style="display: block; margin-bottom: 10px;"><strong>Target Post:</strong></label>

                        <label style="display: block; margin-bottom: 8px;">
                            <input type="radio" name="automuse-comment-target" id="automuse-comment-target-random" value="random" checked style="margin-right: 5px;">
                            Random Posts
                        </label>
                        <p class="description" style="margin: 0 0 12px 25px;">One comment per randomly selected eligible published article with comments enabled. Respects the 24–72 hour cooldown; fewer comments may be generated if too few articles qualify.</p>

                        <label style="display: block; margin-bottom: 8px;">
                            <input type="radio" name="automuse-comment-target" id="automuse-comment-target-specific" value="specific" style="margin-right: 5px;">
                            Specific Post
                        </label>

                        <select id="automuse-manual-comments-post" class="regular-text" style="margin-left: 25px; display: none;">
                            <option value="">Select a post...</option>
                        </select>
                        <p class="description" style="margin: 5px 0 0 25px; display: none;" id="automuse-comment-specific-desc">Targets this published article with comments enabled. Bypasses cooldown, but never its remaining Automuse comment cap.</p>
                    </div>

                    <label for="automuse-manual-comments-count" style="margin-top: 15px; display: block;">Number of comments (1-10):</label>
                    <select id="automuse-manual-comments-count" class="regular-text">
                        <option value="1">1 comment</option>
                        <option value="2">2 comments</option>
                        <option value="3" selected>3 comments</option>
                        <option value="4">4 comments</option>
                        <option value="5">5 comments</option>
                        <option value="6">6 comments</option>
                        <option value="7">7 comments</option>
                        <option value="8">8 comments</option>
                        <option value="9">9 comments</option>
                        <option value="10">10 comments</option>
                    </select>
                    <p class="description">Requests are limited by article eligibility and remaining Automuse comment capacity. <span id="automuse-manual-comments-used" style="font-weight: bold;"></span></p>

                    <div style="margin-top: 20px;">
                        <button type="button" class="button button-primary" id="automuse-manual-generate-comments">Generate Comments Now</button>
                        <span id="automuse-manual-comments-result" style="margin-left: 15px;"></span>
                    </div>
                    <div id="automuse-comment-gen-status" class="automuse-inline-status" style="display:none;"></div>
                </div>
            </div>

        </div>

        <!-- Schedules Tab -->
        <div id="automuse-tab-schedule" class="automuse-tab-content">

            <p class="description">Set up automated content generation on a regular schedule. Your first post generates immediately when you enable a schedule, then continues at the scheduled time.</p>

            <!-- Weekly Schedule Card -->
            <div class="automuse-card automuse-schedule-card" id="automuse-weekly-schedule">
                <h3>📅 Weekly Schedule</h3>
                <p class="description">Generate 1 post per week. Available on all tiers.</p>

                <div class="automuse-toggle-section">
                    <label class="automuse-toggle-label">
                        <input type="checkbox" id="automuse-weekly-toggle" disabled />
                        <span class="automuse-toggle-slider"></span>
                        <span class="automuse-toggle-text">Enable Weekly Schedule</span>
                    </label>
                </div>
                <div id="automuse-weekly-inline-status" class="automuse-inline-status" style="display:none;"></div>

                <div class="automuse-schedule-controls">
                    <div class="automuse-control-row">
                        <label for="automuse-weekly-config">Configuration:</label>
                        <select id="automuse-weekly-config" class="regular-text">
                            <option value="">Select a configuration...</option>
                        </select>
                        <span class="description">Select a config to enable the schedule</span>
                    </div>

                    <div class="automuse-control-row">
                        <label>Posts per week:</label>
                        <span class="automuse-posts-info">1 post (fixed)</span>
                    </div>

                    <div class="automuse-schedule-status disabled" id="automuse-weekly-status">
                        <strong>Status:</strong> Disabled
                    </div>

                    <div class="automuse-schedule-help" id="automuse-weekly-help">
                        <p><strong>ℹ️ First Run Behavior:</strong> When you enable this schedule for the first time, your first post will generate immediately. After that, a new post will be created every 7 days at the same time.</p>
                    </div>
                </div>
            </div>

            <!-- Daily Schedule Card -->
            <div class="automuse-card automuse-schedule-card" id="automuse-daily-schedule">
                <div id="automuse-daily-locked" class="automuse-locked-feature">
                    <div class="automuse-lock-icon">🔒</div>
                    <h3>Daily Schedule - Premium Feature</h3>
                    <p>Unlock daily automated posting</p>
                    <ul>
                        <li>Generate up to 6 posts per day</li>
                        <li>Consistent content schedule</li>
                        <li>Build audience engagement</li>
                    </ul>
                    <p><strong>Upgrade to Premium to unlock this feature</strong></p>
                </div>

                <div id="automuse-daily-content" style="display: none;">
                    <h3>📆 Daily Schedule</h3>
                    <p class="description">Generate posts every day. Available on Premium tier.</p>

                    <div class="automuse-toggle-section">
                        <label class="automuse-toggle-label">
                            <input type="checkbox" id="automuse-daily-toggle" disabled />
                            <span class="automuse-toggle-slider"></span>
                            <span class="automuse-toggle-text">Enable Daily Schedule</span>
                        </label>
                    </div>
                    <div id="automuse-daily-inline-status" class="automuse-inline-status" style="display:none;"></div>

                    <div class="automuse-schedule-controls">
                        <div class="automuse-control-row">
                            <label for="automuse-daily-config">Configuration:</label>
                            <select id="automuse-daily-config" class="regular-text">
                                <option value="">Select a configuration...</option>
                            </select>
                            <span class="description">Select a config to enable the schedule</span>
                        </div>

                        <div class="automuse-control-row">
                            <label for="automuse-daily-posts">Posts per day:</label>
                            <select id="automuse-daily-posts" class="small-text">
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                            </select>
                            <span id="automuse-daily-posts-hint" class="description">Premium: up to 3 posts per day</span>
                        </div>

                        <div class="automuse-schedule-status disabled" id="automuse-daily-status">
                            <strong>Status:</strong> Disabled
                        </div>

                        <div class="automuse-schedule-help" id="automuse-daily-help">
                            <p><strong>ℹ️ First Run Behavior:</strong> When you enable this schedule for the first time, one post will generate immediately (regardless of "Posts per day" setting). After that, the full number of posts will be created daily at the same time.</p>
                        </div>

                        <div class="automuse-premium-hint" id="automuse-daily-premium-hint" style="display: none;">
                            💡 <strong>Upgrade to Premium</strong> for up to 6 posts per day and 20 saved configurations!
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Users Tab -->
        <div id="automuse-tab-users" class="automuse-tab-content">

            <div class="automuse-card">
                <h2>👥 User Generation</h2>

                <div id="automuse-users-locked" class="automuse-locked-feature">
                    <div class="automuse-lock-icon">🔒</div>
                    <h3>User Generation - Premium Feature</h3>
                    <p>Automatically generate realistic user accounts for your site</p>
                    <ul>
                        <li>Create user profiles with unique names and emails</li>
                        <li>Configure user roles and permissions</li>
                        <li>Generate multiple users at once</li>
                        <li>Control user diversity and characteristics</li>
                    </ul>
                    <p><strong>Upgrade to Premium to unlock this feature</strong></p>
                </div>

                <div id="automuse-users-content" style="display: none;">
                    <h3>Generate New Users</h3>
                    <label for="automuse-user-count">Number of users:</label>
                    <input type="number" id="automuse-user-count" min="1" max="25" value="5" class="small-text" />
                    <span style="color: #646970; font-size: 12px; margin-left: 5px;">(Max 25 per batch)</span>

                    <label for="automuse-user-role" style="margin-top: 10px; display: block;">User Role:</label>
                    <select id="automuse-user-role" class="regular-text">
                        <option value="author">Author (For Posts)</option>
                        <option value="subscriber">Subscriber (For Comments)</option>
                    </select>

                    <div style="margin-top: 10px; padding: 10px; background: #f0f6fc; border-left: 3px solid #2271b1;">
                        <p style="margin: 0; font-size: 13px; color: #1d2327;">
                            <strong>Role Guide:</strong><br>
                            • <strong>Author:</strong> Select this if you're using "Random Author" mode in Settings. Authors can be attributed to AI-generated posts.<br>
                            • <strong>Subscriber:</strong> Select this for comment automation. Subscribers can leave comments but cannot create posts.
                        </p>
                    </div>

                    <div style="margin-top: 15px;">
                        <button type="button" class="button button-primary" id="automuse-generate-user-btn">Generate Users</button>
                        <button type="button" class="button" id="automuse-verify-sync" style="margin-left: 10px;">🔄 Verify Sync</button>
                        <span id="automuse-sync-status" style="margin-left: 10px; color: #666;"></span>
                    </div>
                    <div id="automuse-user-gen-status" class="automuse-inline-status" style="display:none;"></div>

                    <h3 style="margin-top: 30px;">Generated Users</h3>

                    <table id="automuse-users-table" class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Display Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>WP User ID</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Dynamically populated by UserManager.js -->
                        </tbody>
                    </table>

                    <div id="automuse-users-pagination"></div>
                </div>
            </div>

        </div>

        <!-- Comments Tab -->
        <div id="automuse-tab-comments" class="automuse-tab-content">

            <div class="automuse-card">
                <h2>💬 Comment Automation</h2>

                <div id="automuse-comments-locked" class="automuse-locked-feature">
                    <div class="automuse-lock-icon">🔒</div>
                    <h3>Comment Automation - Premium Feature</h3>
                    <p>Automatically generate engaging comments on your posts</p>
                    <ul>
                        <li>Create realistic comment threads</li>
                        <li>Configure automatic comment timing</li>
                        <li>Generate comments every 8 hours</li>
                        <li>Use generated users as commenters</li>
                    </ul>
                    <p><strong>Upgrade to Premium to unlock this feature</strong></p>
                </div>

                <div id="automuse-comments-content" style="display: none;">
                    <h3>Automated Comment Generation</h3>
                    <p class="description">
                        Automatically generate realistic comments on your published posts. Comments are created using your generated users.
                    </p>

                    <div class="automuse-card" id="automuse-comments-card">
                        <div class="automuse-toggle-section">
                            <label class="automuse-toggle-label">
                                <input type="checkbox" id="automuse-comments-toggle" />
                                <span class="automuse-toggle-slider"></span>
                                <span class="automuse-toggle-text">Enable Comment Automation</span>
                            </label>
                        </div>

                        <div id="automuse-comments-status" class="automuse-status-info">
                            <strong>Status:</strong> Disabled
                        </div>

                        <div class="automuse-form-group">
                            <label for="automuse-comments-per-run"><strong>Comments per Run:</strong></label>
                            <select id="automuse-comments-per-run" class="regular-text">
                                <option value="1">1 comment</option>
                                <option value="2">2 comments</option>
                                <option value="3" selected>3 comments</option>
                                <option value="4">4 comments</option>
                                <option value="5">5 comments</option>
                                <option value="6">6 comments</option>
                                <option value="7">7 comments</option>
                                <option value="8">8 comments</option>
                                <option value="9">9 comments</option>
                                <option value="10">10 comments</option>
                            </select>
                            <p class="description">Maximum comments per run (every 8 hours). Fewer are generated when insufficient articles qualify.</p>
                        </div>

                        <div style="margin-top: 20px; padding: 15px; background: #f0f6fc; border-left: 4px solid #0073aa;">
                            <p style="margin: 0 0 10px 0;"><strong>ℹ️ How it works:</strong></p>
                            <ul style="margin: 0 0 0 20px; list-style-type: disc;">
                                <li style="margin-bottom: 8px;">Randomly selects published articles with comments enabled, not just the newest posts</li>
                                <li style="margin-bottom: 8px;">Uses your synced generated users as comment authors</li>
                                <li style="margin-bottom: 8px;">At most one comment per article per run, with a persistent random 24–72 hour cooldown after success</li>
                                <li style="margin-bottom: 8px;">Each article has a stable shared Automuse cap: usually 3–5, sometimes 6–10, rarely 11–15. Human comments are unaffected.</li>
                                <li style="margin-bottom: 0;"><strong>Requires:</strong> Generated users synced with WordPress</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <div id="automuse-loading" style="display: none; text-align: center; padding: 20px;">
            <div class="spinner is-active" style="float: none;"></div>
            <p>Processing...</p>
        </div>

    </div> <!-- .automuse-generator-container -->
</div> <!-- .wrap -->

<style>
    /* Ensure proper WordPress admin layout */
    .wrap {
        position: relative;
    }

    .automuse-generator-container {
        max-width: 1200px;
        clear: both;
    }

    .automuse-generator-container::after {
        content: "";
        display: table;
        clear: both;
    }

    .automuse-tier-info {
        background: #fff;
        padding: 15px;
        border: 1px solid #ccd0d4;
        margin-bottom: 20px;
        border-left: 4px solid #0073aa;
    }

    .tier-feature-group {
        background: #f9f9f9;
        padding: 12px;
        border-radius: 4px;
        border: 1px solid #e0e0e0;
    }

    .tier-feature-group strong {
        font-size: 14px;
    }


    .automuse-tabs {
        display: flex;
        gap: 0;
        margin-bottom: 0;
        border-bottom: 1px solid #ccd0d4;
    }

    .automuse-tab {
        background: #f0f0f1;
        border: 1px solid #ccd0d4;
        border-bottom: none;
        padding: 10px 20px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.3s;
    }

    .automuse-tab:hover {
        background: #e5e5e5;
    }

    .automuse-tab.active {
        background: #fff;
        border-bottom: 1px solid #fff;
        margin-bottom: -1px;
        color: #0073aa;
    }

    .automuse-tab:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .automuse-tab-content {
        display: none;
        padding: 0;
    }

    .automuse-tab-content.active {
        display: block;
    }

    .automuse-section {
        background: #fff;
        padding: 20px;
        border: 1px solid #ccd0d4;
        margin-bottom: 20px;
    }

    .automuse-tier-notice {
        padding: 10px 15px;
        margin-bottom: 15px;
        border-left: 4px solid #0073aa;
        background: #e8f4f8;
    }

    .automuse-tier-notice.warning {
        border-left-color: #dba617;
        background: #fcf3cf;
    }

    .automuse-tier-notice.locked {
        border-left-color: #999;
        background: #f0f0f1;
    }

    .automuse-input-group {
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 1px solid #e0e0e0;
    }

    .automuse-input-group:last-child {
        border-bottom: none;
    }

    .automuse-input-group h3 {
        margin-top: 0;
        margin-bottom: 5px;
    }

    .automuse-input-group .description {
        margin-top: 0;
        margin-bottom: 15px;
        color: #666;
    }

    .automuse-tag-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        min-height: 40px;
        padding: 10px;
        background: #f5f5f5;
        border: 1px solid #ddd;
        border-radius: 4px;
    }

    .automuse-tag {
        display: inline-flex;
        align-items: center;
        padding: 5px 10px;
        background: #0073aa;
        color: white;
        border-radius: 3px;
        font-size: 13px;
    }

    .automuse-tag-remove {
        margin-left: 8px;
        cursor: pointer;
        font-weight: bold;
        opacity: 0.8;
    }

    .automuse-tag-remove:hover {
        opacity: 1;
    }

    .automuse-realm-card {
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 15px;
        margin-bottom: 15px;
    }

    .automuse-realm-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 2px solid #0073aa;
    }

    .automuse-realm-header h4 {
        margin: 0;
        font-size: 16px;
    }

    .automuse-realm-section {
        margin-bottom: 15px;
    }

    .automuse-realm-section label {
        display: block;
        font-weight: 600;
        margin-bottom: 5px;
        color: #333;
    }

    .automuse-schedule-item {
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 15px;
        margin-bottom: 10px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .automuse-schedule-info h4 {
        margin: 0 0 5px 0;
    }

    .automuse-schedule-info p {
        margin: 0;
        color: #666;
        font-size: 13px;
    }

    .automuse-locked-feature {
        text-align: center;
        padding: 40px;
        background: #f9f9f9;
        border: 2px dashed #ccc;
        border-radius: 8px;
    }

    .automuse-lock-icon {
        font-size: 48px;
        margin-bottom: 15px;
    }

    .automuse-custom-article-section {
        margin-top: 28px;
        padding-top: 24px;
        border-top: 2px solid #dcdcde;
    }

    .automuse-custom-article-header {
        margin-bottom: 16px;
    }

    .automuse-custom-article-header h3 {
        margin: 0 0 4px 0;
        font-size: 15px;
        font-weight: 600;
        color: #1d2327;
    }

    .automuse-custom-article-header .description {
        margin: 0;
        color: #646970;
        font-size: 13px;
    }

    .automuse-subfeature-lock {
        padding: 20px 24px;
        margin-top: 0;
    }

    .automuse-subfeature-lock .automuse-lock-icon {
        font-size: 28px;
        margin-bottom: 8px;
    }

    .automuse-prompt-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    @media (max-width: 900px) {
        .automuse-prompt-grid {
            grid-template-columns: 1fr;
        }
    }

    .automuse-prompt-field,
    .automuse-taxonomy-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .automuse-prompt-field label,
    .automuse-taxonomy-field label {
        font-size: 13px;
        font-weight: 600;
        color: #1d2327;
        margin: 0;
    }

    .automuse-field-hint {
        font-size: 12px;
        color: #646970;
        line-height: 1.4;
    }

    .automuse-prompt-textarea {
        width: 100%;
        min-height: 130px;
        font-size: 13px;
        line-height: 1.6;
        resize: vertical;
        border: 1px solid #8c8f94;
        border-radius: 3px;
        padding: 8px 10px;
        font-family: inherit;
        color: #1d2327;
        background: #fff;
        box-sizing: border-box;
    }

    .automuse-prompt-textarea:focus {
        border-color: #2271b1;
        box-shadow: 0 0 0 1px #2271b1;
        outline: none;
    }

    .automuse-custom-taxonomy-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    @media (max-width: 900px) {
        .automuse-custom-taxonomy-grid {
            grid-template-columns: 1fr;
        }
    }

    .automuse-multi-select {
        width: 100%;
        min-height: 130px;
        font-size: 13px;
        border: 1px solid #8c8f94;
        border-radius: 3px;
        padding: 4px;
        box-sizing: border-box;
    }

    .automuse-multi-select:focus {
        border-color: #2271b1;
        box-shadow: 0 0 0 1px #2271b1;
        outline: none;
    }

    .automuse-custom-article-actions {
        padding-top: 4px;
    }

    .automuse-locked-feature h3 {
        margin-bottom: 10px;
        color: #333;
    }

    .automuse-locked-feature ul {
        text-align: left;
        display: inline-block;
        margin: 20px 0;
    }

    .automuse-locked-feature li {
        margin-bottom: 8px;
        color: #666;
    }

    .automuse-notice {
        padding: 10px 15px;
        margin: 15px 0;
        border-left: 4px solid;
    }

    .automuse-notice.success {
        background: #d4edda;
        border-color: #28a745;
        color: #155724;
    }

    .automuse-notice.error {
        background: #f8d7da;
        border-color: #dc3545;
        color: #721c24;
    }

    .automuse-notice.warning {
        background: #fff3cd;
        border-color: #ffc107;
        color: #856404;
    }

    /* Toggle Switch */
    .automuse-toggle-section {
        margin: 20px 0;
    }

    .automuse-toggle-label {
        display: flex;
        align-items: center;
        cursor: pointer;
        user-select: none;
    }

    .automuse-toggle-label input[type="checkbox"] {
        display: none;
    }

    .automuse-toggle-slider {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 26px;
        background-color: #ccc;
        border-radius: 26px;
        transition: background-color 0.3s;
        margin-right: 10px;
    }

    .automuse-toggle-slider:before {
        content: "";
        position: absolute;
        height: 20px;
        width: 20px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        border-radius: 50%;
        transition: transform 0.3s;
    }

    .automuse-toggle-label input[type="checkbox"]:checked+.automuse-toggle-slider {
        background-color: #0073aa;
    }

    .automuse-toggle-label input[type="checkbox"]:checked+.automuse-toggle-slider:before {
        transform: translateX(24px);
    }

    .automuse-toggle-text {
        font-weight: 600;
        font-size: 14px;
    }

    .automuse-status-info {
        padding: 10px;
        margin: 15px 0;
        background: #f5f5f5;
        border-left: 4px solid #ccc;
        border-radius: 3px;
    }

    .automuse-status-info.enabled {
        background: #d4edda;
        border-left-color: #28a745;
        color: #155724;
    }

    .automuse-status-info.disabled {
        background: #f8d7da;
        border-left-color: #dc3545;
        color: #721c24;
    }

    .automuse-form-group {
        margin: 20px 0;
    }

    .automuse-form-group label {
        display: block;
        margin-bottom: 5px;
    }
</style>

<?php
$ajax_nonce = wp_create_nonce('automuse_nonce');
?>

<script>
    var automuseConfigData = {
        ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
        nonce: '<?php echo $ajax_nonce; ?>',
        site_id: '<?php echo get_option('automuse_site_id'); ?>',
        api_secret: '<?php echo get_option('automuse_api_secret'); ?>',
        tierInfo: null,
        adverbs: [],
        nouns: [],
        realms: {},
        currentConfigId: null
    };
</script>

<!-- config-builder.js is loaded via wp_enqueue_script in class-automuse-admin.php -->
<!-- Either config-builder.js (legacy) OR config-builder-v2.js (modular) loads based on automuse_use_modular_js option -->