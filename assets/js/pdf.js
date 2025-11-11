// PDF Generation functionality for NOVA Share Market
class PDFGenerator {
    constructor() {
        this.isGenerating = false;
    }

    // Generate investment report PDF
    async generateInvestmentReport(userData, transactions) {
        if (this.isGenerating) return;
        
        this.isGenerating = true;
        const { jsPDF } = window.jspdf;
        
        try {
            const doc = new jsPDF();
            
            // Add header
            this.addHeader(doc);
            
            // Add user information
            this.addUserInfo(doc, userData);
            
            // Add investment summary
            this.addInvestmentSummary(doc, userData);
            
            // Add transactions
            this.addTransactions(doc, transactions);
            
            // Add footer
            this.addFooter(doc);
            
            // Save PDF
            doc.save(`NOVA_Investment_Report_${userData.uid}_${this.getCurrentDate()}.pdf`);
            
        } catch (error) {
            console.error('PDF generation failed:', error);
            this.showError('Failed to generate PDF. Please try again.');
        } finally {
            this.isGenerating = false;
        }
    }

    // Generate sell form PDF
    async generateSellForm(sellData) {
        if (this.isGenerating) return;
        
        this.isGenerating = true;
        const { jsPDF } = window.jspdf;
        
        try {
            const doc = new jsPDF();
            
            // Add header
            this.addHeader(doc, 'NOVA SHARE TRANSFER FORM');
            
            // Add transaction details
            this.addSellFormDetails(doc, sellData);
            
            // Add terms and conditions
            this.addTermsAndConditions(doc);
            
            // Add signatures
            this.addSignatures(doc);
            
            // Save PDF
            doc.save(`NOVA_Sell_Form_${sellData.sellerUID}_${this.getCurrentDate()}.pdf`);
            
        } catch (error) {
            console.error('PDF generation failed:', error);
            this.showError('Failed to generate sell form. Please try again.');
        } finally {
            this.isGenerating = false;
        }
    }

    addHeader(doc, title = 'NOVA SHARE MARKET') {
        // Logo placeholder
        doc.setFillColor(0, 180, 216);
        doc.rect(10, 10, 30, 15, 'F');
        
        // Title
        doc.setFontSize(20);
        doc.setTextColor(0, 180, 216);
        doc.text(title, 105, 20, { align: 'center' });
        
        // Date
        doc.setFontSize(10);
        doc.setTextColor(100, 100, 100);
        doc.text(`Generated: ${new Date().toLocaleDateString()}`, 10, 30);
        
        doc.setDrawColor(0, 180, 216);
        doc.line(10, 35, 200, 35);
    }

    addUserInfo(doc, userData) {
        doc.setFontSize(16);
        doc.setTextColor(0, 0, 0);
        doc.text('Personal Information', 10, 50);
        
        doc.setFontSize(11);
        doc.text(`UID: ${userData.uid}`, 10, 65);
        doc.text(`Username: ${userData.username}`, 10, 75);
        doc.text(`Email: ${userData.email}`, 10, 85);
        doc.text(`Member Since: ${userData.memberSince}`, 10, 95);
    }

    addInvestmentSummary(doc, userData) {
        let yPosition = 115;
        
        doc.setFontSize(16);
        doc.text('Investment Summary', 10, yPosition);
        yPosition += 15;
        
        doc.setFontSize(11);
        doc.text(`Total Investment: BDT ${userData.totalInvestment}`, 10, yPosition);
        yPosition += 10;
        doc.text(`NOVA Owned: ${userData.novaOwned} NOVA`, 10, yPosition);
        yPosition += 10;
        doc.text(`Current Market Price: BDT ${userData.currentPrice}`, 10, yPosition);
        yPosition += 10;
        doc.text(`Current Portfolio Value: BDT ${userData.currentValue}`, 10, yPosition);
        yPosition += 10;
        doc.text(`Profit/Loss: BDT ${userData.profitLoss} (${userData.profitLossPercentage}%)`, 10, yPosition);
    }

    addTransactions(doc, transactions) {
        let yPosition = 180;
        
        doc.setFontSize(16);
        doc.text('Recent Transactions', 10, yPosition);
        yPosition += 15;
        
        if (transactions.length === 0) {
            doc.setFontSize(11);
            doc.text('No transactions found', 10, yPosition);
            return;
        }
        
        // Table headers
        doc.setFontSize(10);
        doc.setFillColor(240, 240, 240);
        doc.rect(10, yPosition, 190, 10, 'F');
        doc.setTextColor(0, 0, 0);
        doc.text('Date', 12, yPosition + 7);
        doc.text('Type', 50, yPosition + 7);
        doc.text('Amount', 80, yPosition + 7);
        doc.text('Status', 120, yPosition + 7);
        
        yPosition += 10;
        
        // Transaction rows
        transactions.forEach((transaction, index) => {
            if (yPosition > 270) {
                doc.addPage();
                yPosition = 20;
            }
            
            doc.setFontSize(9);
            doc.text(transaction.date, 12, yPosition + 7);
            doc.text(transaction.type, 50, yPosition + 7);
            doc.text(`BDT ${transaction.amount}`, 80, yPosition + 7);
            doc.text(transaction.status, 120, yPosition + 7);
            
            yPosition += 10;
        });
    }

    addSellFormDetails(doc, sellData) {
        let yPosition = 50;
        
        doc.setFontSize(14);
        doc.text('Transaction Details', 10, yPosition);
        yPosition += 15;
        
        doc.setFontSize(11);
        doc.text(`Transaction ID: TXN_${Math.random().toString(36).substr(2, 9).toUpperCase()}`, 10, yPosition);
        yPosition += 10;
        doc.text(`Date: ${new Date().toLocaleString()}`, 10, yPosition);
        yPosition += 15;
        
        doc.setFontSize(12);
        doc.text('Seller Information', 10, yPosition);
        yPosition += 10;
        doc.setFontSize(11);
        doc.text(`UID: ${sellData.sellerUID}`, 10, yPosition);
        yPosition += 10;
        doc.text(`Username: ${sellData.sellerUsername}`, 10, yPosition);
        yPosition += 15;
        
        doc.setFontSize(12);
        doc.text('Transfer Details', 10, yPosition);
        yPosition += 10;
        doc.setFontSize(11);
        doc.text(`NOVA Amount: ${sellData.novaAmount} NOVA`, 10, yPosition);
        yPosition += 10;
        doc.text(`Price per NOVA: BDT ${sellData.expectedPrice}`, 10, yPosition);
        yPosition += 10;
        doc.text(`Total Value: BDT ${sellData.totalValue}`, 10, yPosition);
    }

    addTermsAndConditions(doc) {
        doc.setFontSize(12);
        doc.text('Terms and Conditions', 10, 150);
        
        doc.setFontSize(9);
        const terms = [
            '1. This form must be completed by both parties (Seller and Buyer).',
            '2. The Seller agrees to transfer the specified NOVA amount.',
            '3. The Buyer agrees to pay the total amount to the Seller.',
            '4. Payment must be completed within 24 hours.',
            '5. Both parties must verify through official Google Form.',
            '6. NOVA Share Market acts as an intermediary.',
            '7. Transaction is final once approved by administration.',
            '8. Disputes must be reported within 48 hours.'
        ];
        
        terms.forEach((term, index) => {
            doc.text(term, 12, 165 + (index * 6));
        });
    }

    addSignatures(doc) {
        const yPosition = 220;
        
        doc.text('Seller Signature:', 20, yPosition);
        doc.text('Buyer Signature:', 120, yPosition);
        
        doc.line(20, yPosition + 5, 80, yPosition + 5);
        doc.line(120, yPosition + 5, 180, yPosition + 5);
        
        doc.text('Date: ______________', 20, yPosition + 15);
        doc.text('Date: ______________', 120, yPosition + 15);
        
        // Official stamp
        doc.setFillColor(255, 255, 255);
        doc.setDrawColor(255, 0, 0);
        doc.circle(150, yPosition + 30, 15, 'FD');
        doc.setFontSize(8);
        doc.setTextColor(255, 0, 0);
        doc.text('OFFICIAL', 145, yPosition + 30);
    }

    addFooter(doc) {
        const pageCount = doc.internal.getNumberOfPages();
        
        for (let i = 1; i <= pageCount; i++) {
            doc.setPage(i);
            doc.setFontSize(8);
            doc.setTextColor(100, 100, 100);
            doc.text(`Page ${i} of ${pageCount}`, 105, 290, { align: 'center' });
            doc.text('NOVA Share Market - Confidential Report', 105, 295, { align: 'center' });
        }
    }

    getCurrentDate() {
        return new Date().toISOString().split('T')[0];
    }

    showError(message) {
        // Create error notification
        const errorDiv = document.createElement('div');
        errorDiv.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #ff1744;
            color: white;
            padding: 1rem;
            border-radius: 5px;
            z-index: 10000;
            max-width: 300px;
        `;
        errorDiv.textContent = message;
        
        document.body.appendChild(errorDiv);
        
        setTimeout(() => {
            document.body.removeChild(errorDiv);
        }, 5000);
    }
}

// Initialize PDF generator
const pdfGenerator = new PDFGenerator();

// Export for global use
window.NOVAPDF = pdfGenerator;