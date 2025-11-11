        </main>
        
        <footer class="main-footer">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>NOVA Share Market</h4>
                    <p>Virtual Trading Platform &copy; <?php echo date('Y'); ?> NOVA COIN</p>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Portfolio</a></li>
                        <li><a href="market.php">Market</a></li>
                        <li><a href="account.php">Account</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Support</h4>
                    <p>Email: support@novashare.com</p>
                    <p>Phone: +880 XXXX-XXXXXX</p>
                </div>
            </div>
        </footer>
    </div>

        <!-- Transfer/Sell Modal -->
    <div id="transferModal" class="modal">
        <div class="modal-content neon-card">
            <span class="close">&times;</span>
            
            <!-- Step 1: Transfer Details -->
            <div id="transferStep1" class="transfer-step active">
                <h3>🌌 Transfer/Sell NOVA</h3>
                
                <div class="step-indicator">
                    <div class="step active">
                        <div class="step-number">1</div>
                        <div class="step-label">Details</div>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <div class="step-label">Fee Payment</div>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-label">Confirmation</div>
                    </div>
                </div>

                <div class="transfer-info">
                    <h4>⚠️ Important Notice</h4>
                    <p>To transfer or sell your NOVA, you must pay a 10% platform fee on your profit.</p>
                    <ul>
                        <li>10% fee applies to your profit amount</li>
                        <li>Fee must be paid via deposit before processing</li>
                        <li>Transfers are processed within 24 hours</li>
                        <li>Minimum transfer amount: 0.1 NOVA</li>
                    </ul>
                </div>

                <form id="transferForm">
                    <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                    
                    <div class="form-group">
                        <label>
                            <input type="radio" name="transfer_type" value="sell" checked onchange="toggleTransferType()"> 
                            Sell to Platform
                        </label>
                        <label>
                            <input type="radio" name="transfer_type" value="transfer" onchange="toggleTransferType()"> 
                            Transfer to User
                        </label>
                    </div>

                    <div id="recipientSection" class="form-group" style="display: none;">
                        <label for="recipient_uid">Recipient UID</label>
                        <input type="text" id="recipient_uid" name="recipient_uid" class="neon-input" 
                               placeholder="Enter recipient's UID (e.g., USER00123)">
                        <div class="input-info" id="recipientInfo"></div>
                    </div>

                    <div class="form-group">
                        <label for="transfer_nova_amount">NOVA Amount</label>
                        <input type="number" id="transfer_nova_amount" name="nova_amount" 
                               step="0.000001" min="0.1" required class="neon-input"
                               placeholder="Enter NOVA amount to transfer/sell">
                        <div class="input-info">Available: <span id="availableNova">0.000000 NOVA</span></div>
                    </div>

                    <div class="fee-breakdown">
                        <h4>Fee Breakdown</h4>
                        <div class="fee-item">
                            <span class="fee-label">Your Investment:</span>
                            <span class="fee-value" id="investmentValue">৳ 0.00</span>
                        </div>
                        <div class="fee-item">
                            <span class="fee-label">Current Value:</span>
                            <span class="fee-value" id="currentValue">৳ 0.00</span>
                        </div>
                        <div class="fee-item">
                            <span class="fee-label">Profit:</span>
                            <span class="fee-value" id="profitValue">৳ 0.00</span>
                        </div>
                        <div class="fee-item">
                            <span class="fee-label">Platform Fee (10%):</span>
                            <span class="fee-value" id="platformFee">৳ 0.00</span>
                        </div>
                    </div>

                    <div class="platform-fee-warning" id="feeWarning" style="display: none;">
                        <h4>⚠️ Platform Fee Required</h4>
                        <p>You must pay the platform fee before your transfer/sell can be processed.</p>
                    </div>

                    <button type="button" class="btn btn-primary glow-button btn-full" onclick="showFeePaymentStep()">
                        Continue to Fee Payment
                    </button>
                </form>
            </div>

            <!-- Step 2: Fee Payment -->
            <div id="transferStep2" class="transfer-step">
                <h3>💰 Pay Platform Fee</h3>
                
                <div class="step-indicator">
                    <div class="step completed">
                        <div class="step-number">✓</div>
                        <div class="step-label">Details</div>
                    </div>
                    <div class="step active">
                        <div class="step-number">2</div>
                        <div class="step-label">Fee Payment</div>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-label">Confirmation</div>
                    </div>
                </div>

                <div class="transfer-details">
                    <h4>Transfer Summary</h4>
                    <div class="fee-item">
                        <span class="fee-label">NOVA Amount:</span>
                        <span class="fee-value" id="summaryNovaAmount">0 NOVA</span>
                    </div>
                    <div class="fee-item">
                        <span class="fee-label">Platform Fee:</span>
                        <span class="fee-value" id="summaryPlatformFee">৳ 0.00</span>
                    </div>
                    <div class="fee-item">
                        <span class="fee-label">Transfer Type:</span>
                        <span class="fee-value" id="summaryTransferType">Sell</span>
                    </div>
                </div>

                <form id="feePaymentForm">
                    <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="pay_platform_fee">
                    <input type="hidden" id="fee_nova_amount" name="nova_amount">
                    <input type="hidden" id="fee_recipient_uid" name="recipient_uid">
                    <input type="hidden" id="fee_transfer_type" name="transfer_type">
                    <input type="hidden" id="fee_platform_fee" name="platform_fee">
                    
                    <div class="form-group">
                        <label for="fee_amount">Amount (৳)</label>
                        <input type="number" id="fee_amount" name="amount" step="0.01" min="100" 
                               required class="neon-input" placeholder="Minimum ৳ 100" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="fee_payment_method">Payment Method</label>
                        <select id="fee_payment_method" name="payment_method" required class="neon-input">
                            <option value="">Select Method</option>
                            <option value="bKash">bKash</option>
                            <option value="Nagad">Nagad</option>
                            <option value="Binance">Binance</option>
                            <option value="Bank">Bank Transfer</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="fee_txn_code">Transaction Code</label>
                        <input type="text" id="fee_txn_code" name="txn_code" required class="neon-input" 
                               placeholder="Enter transaction ID">
                    </div>
                    
                    <div class="payment-instructions">
                        <h4>Payment Instructions:</h4>
                        <div class="instructions">
                            <div class="method-instruction" id="fee_bKash_instruction" style="display: none;">
                                <p><strong>bKash Number:</strong> 01XXXXXXXXX</p>
                                <p><strong>Type:</strong> Send Money</p>
                                <p><strong>Reference:</strong> NOVA-FEE-<span id="bKashRef"></span></p>
                            </div>
                            <div class="method-instruction" id="fee_Nagad_instruction" style="display: none;">
                                <p><strong>Nagad Number:</strong> 01XXXXXXXXX</p>
                                <p><strong>Type:</strong> Send Money</p>
                                <p><strong>Reference:</strong> NOVA-FEE-<span id="NagadRef"></span></p>
                            </div>
                            <div class="method-instruction" id="fee_Binance_instruction" style="display: none;">
                                <p><strong>Wallet Address:</strong> 0x742d35Cc6634C0532925a3b8D</p>
                                <p><strong>Network:</strong> BEP20</p>
                                <p><strong>Reference:</strong> NOVA-FEE-<span id="BinanceRef"></span></p>
                            </div>
                            <div class="method-instruction" id="fee_Bank_instruction" style="display: none;">
                                <p><strong>Bank:</strong> NOVA Bank Ltd.</p>
                                <p><strong>Account:</strong> 1234567890123</p>
                                <p><strong>Branch:</strong> Principal Branch</p>
                                <p><strong>Reference:</strong> NOVA-FEE-<span id="BankRef"></span></p>
                            </div>
                        </div>
                    </div>

                    <div class="processing-time">
                        <h4>⏰ Processing Time</h4>
                        <p>Your transfer/sell request will be processed within 24 hours after fee payment verification.</p>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="backToStep1()">
                            ← Back
                        </button>
                        <button type="submit" class="btn btn-primary glow-button">
                            Submit Fee Payment
                        </button>
                    </div>
                </form>
            </div>

            <!-- Step 3: Confirmation -->
            <div id="transferStep3" class="transfer-step">
                <h3>✅ Request Submitted</h3>
                
                <div class="step-indicator">
                    <div class="step completed">
                        <div class="step-number">✓</div>
                        <div class="step-label">Details</div>
                    </div>
                    <div class="step completed">
                        <div class="step-number">✓</div>
                        <div class="step-label">Fee Payment</div>
                    </div>
                    <div class="step active">
                        <div class="step-number">3</div>
                        <div class="step-label">Confirmation</div>
                    </div>
                </div>

                <div class="confirmation-message">
                    <div class="success-icon">✅</div>
                    <h4>Transfer/Sell Request Submitted Successfully!</h4>
                    <p>Your request has been received and is pending fee verification.</p>
                    
                    <div class="request-details">
                        <div class="detail-item">
                            <strong>Request ID:</strong>
                            <span id="confirmationRequestId">Loading...</span>
                        </div>
                        <div class="detail-item">
                            <strong>NOVA Amount:</strong>
                            <span id="confirmationNovaAmount">0 NOVA</span>
                        </div>
                        <div class="detail-item">
                            <strong>Platform Fee:</strong>
                            <span id="confirmationPlatformFee">৳ 0.00</span>
                        </div>
                        <div class="detail-item">
                            <strong>Estimated Processing:</strong>
                            <span>24 Hours</span>
                        </div>
                    </div>

                    <div class="processing-time">
                        <h4>📋 Next Steps</h4>
                        <ul>
                            <li>Wait for fee payment verification (usually 1-2 hours)</li>
                            <li>Your transfer/sell will be processed within 24 hours</li>
                            <li>You'll receive a confirmation email once completed</li>
                            <li>Check your transaction history for updates</li>
                        </ul>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn btn-primary glow-button btn-full" onclick="closeTransferModal()">
                            Close
                        </button>
                        <a href="account.php" class="btn btn-secondary btn-full">
                            View Transaction History
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
<!-- </html> -->