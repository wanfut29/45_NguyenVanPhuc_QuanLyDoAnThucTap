# ERP Simulator for Smart-Thesis

This tool simulates the University's ERP server, generating realistic academic data and synchronizing it with the Smart-Thesis Core API.

## Installation

1. Ensure you have Python 3.8+ installed.
2. Install dependencies:
   ```bash
   pip install -r requirements.txt
   ```

## Usage

1. Start your local web server (XAMPP/Apache).
2. Ensure the `api/v1/sync_erp.php` file is accessible at the configured URL.
3. Run the simulator:
   ```bash
   python simulator.py
   ```

## Data Characteristics
- **Lecturers**: 50 records with professional Vietnamese titles.
- **Students**: 1,500 records.
- **Topics**: 300 IT-focused topics.
- **Academic Gatekeeper Demo**: 20% of students are generated with GPA < 2.8 and low conduct scores to test system compliance rules.
