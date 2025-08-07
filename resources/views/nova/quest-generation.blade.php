<!DOCTYPE html>
<html>
<head>
    <title>Generate Daily Quest - Nova Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f9fafb;
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 24px;
            text-align: center;
        }
        .content {
            padding: 24px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #374151;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .checkbox-group {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .checkbox-item input {
            width: auto;
        }
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            transition: opacity 0.2s;
        }
        .btn:hover {
            opacity: 0.9;
        }
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .result {
            margin-top: 20px;
            padding: 16px;
            border-radius: 6px;
            display: none;
        }
        .result.success {
            background: #d1fae5;
            border: 1px solid #10b981;
            color: #065f46;
        }
        .result.error {
            background: #fee2e2;
            border: 1px solid #ef4444;
            color: #991b1b;
        }
        .help-text {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🤖 Generate Daily Quest</h1>
            <p>Create AI-powered quests with intelligent verification and educational content</p>
        </div>
        
        <div class="content">
            <form id="questForm">
                <div class="form-group">
                    <label for="template">Template Type</label>
                    <select id="template" name="template">
                        <option value="">Auto-select</option>
                        <option value="wallet">Wallet</option>
                        <option value="staking">Staking</option>
                        <option value="social">Social</option>
                        <option value="technical">Technical</option>
                        <option value="general">General</option>
                    </select>
                    <div class="help-text">Quest category (auto-selected if not specified)</div>
                </div>

                <div class="form-group">
                    <label for="difficulty">Difficulty Level</label>
                    <select id="difficulty" name="difficulty">
                        <option value="">Auto-calculate</option>
                        <option value="1">Level 1 (Easy)</option>
                        <option value="2">Level 2 (Medium-Easy)</option>
                        <option value="3">Level 3 (Medium)</option>
                        <option value="4">Level 4 (Hard)</option>
                        <option value="5">Level 5 (Expert)</option>
                    </select>
                    <div class="help-text">Quest difficulty (auto-calculated based on distribution if not specified)</div>
                </div>

                <div class="form-group">
                    <label for="points">Points Reward</label>
                    <input type="number" id="points" name="points" placeholder="e.g., 500">
                    <div class="help-text">Point reward value (auto-calculated based on difficulty if not specified)</div>
                </div>

                <div class="form-group">
                    <label for="theme">Custom Theme</label>
                    <input type="text" id="theme" name="theme" placeholder="e.g., Apex Fusion Skyline Bridge, Nexus EVM">
                    <div class="help-text">Custom theme or topic for educational quest generation</div>
                </div>

                <div class="form-group">
                    <label>Generation Modes</label>
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" id="text" name="text">
                            <label for="text">Enhanced Text</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="badge" name="badge">
                            <label for="badge">Smart Badge</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="cover" name="cover">
                            <label for="cover">Cover Image</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="all" name="all">
                            <label for="all">All Modes</label>
                        </div>
                    </div>
                    <div class="help-text">Select AI enhancement modes to apply</div>
                </div>

                <div class="form-group">
                    <div class="checkbox-item">
                        <input type="checkbox" id="force" name="force">
                        <label for="force">Force Generation (even if today's quest exists)</label>
                    </div>
                </div>

                <button type="submit" class="btn" id="generateBtn">🚀 Generate Quest</button>
            </form>

            <div id="result" class="result">
                <div id="resultMessage"></div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('questForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const btn = document.getElementById('generateBtn');
            const result = document.getElementById('result');
            const resultMessage = document.getElementById('resultMessage');
            
            btn.disabled = true;
            btn.textContent = '⏳ Generating...';
            result.style.display = 'none';
            
            const formData = new FormData(this);
            const data = {};
            
            // Convert FormData to object
            for (let [key, value] of formData.entries()) {
                if (this.elements[key].type === 'checkbox') {
                    data[key] = this.elements[key].checked;
                } else {
                    data[key] = value || null;
                }
            }
            
            try {
                const response = await fetch('/nova-api/quest-generation/generate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(data)
                });
                
                const responseData = await response.json();
                
                if (responseData.success) {
                    result.className = 'result success';
                    resultMessage.textContent = '✅ ' + responseData.message;
                } else {
                    result.className = 'result error';
                    resultMessage.textContent = '❌ ' + responseData.message;
                }
                
                result.style.display = 'block';
                
            } catch (error) {
                result.className = 'result error';
                resultMessage.textContent = '❌ Network error: ' + error.message;
                result.style.display = 'block';
            }
            
            btn.disabled = false;
            btn.textContent = '🚀 Generate Quest';
        });
        
        // Handle "All Modes" checkbox
        document.getElementById('all').addEventListener('change', function() {
            const checkboxes = ['text', 'badge', 'cover'];
            checkboxes.forEach(id => {
                document.getElementById(id).checked = this.checked;
            });
        });
    </script>
</body>
</html> 