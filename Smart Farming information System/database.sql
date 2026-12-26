-- Database creation script for Smart Farming Information System (SFIS)
-- Database name: sfis_db

CREATE DATABASE IF NOT EXISTS `sfis_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `sfis_db`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `fullname` VARCHAR(100) NOT NULL,
  `location` VARCHAR(100) DEFAULT 'Lagos, Nigeria',
  `latitude` DECIMAL(10, 6) DEFAULT 6.5244,
  `longitude` DECIMAL(10, 6) DEFAULT 3.3792,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Crops Table (Planting Records)
CREATE TABLE IF NOT EXISTS `crops` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `crop_name` ENUM('Maize', 'Rice', 'Cassava', 'Tomatoes', 'Beans') NOT NULL,
  `variety` VARCHAR(100) NOT NULL,
  `planting_date` DATE NOT NULL,
  `expected_harvest_date` DATE DEFAULT NULL,
  `area_size` DECIMAL(10, 2) NOT NULL,
  `area_unit` ENUM('Acres', 'Hectares', 'Plots') DEFAULT 'Acres',
  `status` ENUM('Planted', 'Growing', 'Harvested', 'Failed') DEFAULT 'Planted',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Inputs Table (Fertilizer, Pesticides, Water, etc.)
CREATE TABLE IF NOT EXISTS `inputs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `crop_id` INT NOT NULL,
  `input_type` ENUM('Fertilizer', 'Pesticide', 'Seeds', 'Water', 'Labor', 'Other') NOT NULL,
  `input_name` VARCHAR(100) NOT NULL,
  `quantity` VARCHAR(50) NOT NULL,
  `cost` DECIMAL(10, 2) DEFAULT 0.00,
  `date_applied` DATE NOT NULL,
  `notes` TEXT DEFAULT NULL,
  FOREIGN KEY (`crop_id`) REFERENCES `crops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Harvests Table (Yields and Revenue)
CREATE TABLE IF NOT EXISTS `harvests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `crop_id` INT NOT NULL,
  `harvest_date` DATE NOT NULL,
  `quantity` DECIMAL(10, 2) NOT NULL,
  `unit` VARCHAR(20) DEFAULT 'kg',
  `revenue` DECIMAL(10, 2) DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  FOREIGN KEY (`crop_id`) REFERENCES `crops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Advisories Table
CREATE TABLE IF NOT EXISTS `advisories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `category` ENUM('Soil Health', 'Pest Control', 'Irrigation', 'General Advice', 'Harvesting') NOT NULL,
  `crop_type` ENUM('Maize', 'Rice', 'Cassava', 'Tomatoes', 'Beans', 'All') NOT NULL,
  `content` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Data for Advisories
INSERT INTO `advisories` (`title`, `category`, `crop_type`, `content`) VALUES
-- Maize Advisories
('Nitrogen Application for Maize', 'Soil Health', 'Maize', 'Maize is a heavy nitrogen feeder. Apply NPK 15-15-15 fertilizer at planting (about 2-3 bags per hectare). Top-dress with Urea at 4-6 weeks after planting when the maize is at knee-height. Ensure the soil is sufficiently moist before applying granular urea to prevent nitrogen loss to the air.'),
('Fall Armyworm Management', 'Pest Control', 'Maize', 'Monitor the maize whorls regularly starting 2 weeks post-germination. Look for pinholes, windowpane leaf feeding, or sawdust-like frass. Apply Emamectin Benzoate or Chlorantraniliprole insecticides into the whorls during late afternoon/early morning when larvae are actively feeding.'),
('Maize Moisture Level at Harvest', 'Harvesting', 'Maize', 'Harvest maize for grain when the moisture content drops to 15-18%. The black layer at the base of the kernel indicates physiological maturity. Dry kernels on clean tarpaulins immediately to prevent aflatoxin contamination and grain weevil attacks.'),

-- Rice Advisories
('Water Management in Wet Rice Cultivation', 'Irrigation', 'Rice', 'Maintain a shallow water depth of 2-5 cm during the vegetative stage to suppress weed growth. Slowly increase water depth to 5-10 cm during panicle initiation and flowering. Fully drain the fields 10-14 days before the expected harvest date to ensure uniform crop ripening and allow the soil to firm up.'),
('Preventing Rice Blast Infection', 'Pest Control', 'Rice', 'Rice Blast (caused by Pyricularia oryzae) is a devastating disease. Avoid excessive nitrogen applications which result in lush, soft tissues susceptible to fungus. Use certified disease-free seeds and maintain recommended plant density to improve air movement inside the crop canopy.'),
('Optimal Rice Harvesting Timeline', 'Harvesting', 'Rice', 'Harvest rice when 80-85% of the grains on the panicle have turned from green to straw-colored/golden-yellow. Harvesting too early results in chalky and broken grains, while harvesting too late leads to grain shattering and severe losses.'),

-- Cassava Advisories
('Optimal Weed Control in Cassava Fields', 'General Advice', 'Cassava', 'Keep the cassava field weed-free during the critical first 3-4 months after planting. Once the canopy closes, weeds will naturally be suppressed. Use shallow hoeing during weeding to avoid cutting the fragile shallow roots forming tuberous storage roots.'),
('Healthy Cassava Stem Cuttings Selection', 'General Advice', 'Cassava', 'Select healthy stem cuttings (20-25 cm long with 4-6 growth nodes) from plants that are 8-12 months old. Ensure stem cuttings are from parent plants free of Cassava Mosaic Disease (CMD) and Cassava Brown Streak Disease (CBSD). Plant cuttings either vertically or slanted at a 45-degree angle in moist ridges.'),
('Managing Cassava Root Rot', 'Soil Health', 'Cassava', 'Avoid planting cassava in waterlogged soils. Use raised ridges or mounds to facilitate drainage. If root rot (characterized by wilting leaves and foul-smelling soft tubers) is observed, immediately harvest healthy plants, destroy infected ones, and rotate the field with legumes like cowpeas or groundnuts.'),

-- Tomatoes Advisories
('Staking and Pruning Tomato Vines', 'General Advice', 'Tomatoes', 'Stake indeterminate tomato varieties using bamboo poles or wooden stakes 2-3 weeks after transplanting. Keep foliage and fruit off the wet ground to reduce soil-borne diseases such as Early and Late Blight. Regularly pinch off side shoots (suckers) growing in the leaf axils to force the plant to focus energy on producing bigger tomatoes.'),
('Blossom End Rot Prevention', 'Soil Health', 'Tomatoes', 'Blossom End Rot is a dry, black leathery scar on the bottom of tomato fruits, caused by calcium deficiency and inconsistent watering. Apply agricultural lime (calcium carbonate) to the soil prior to transplanting and maintain a uniform drip or furrow irrigation schedule to ensure calcium transport to fruits.'),
('Managing Tomato Red Spider Mites', 'Pest Control', 'Tomatoes', 'Look for fine webbing and yellow stippling on the undersides of tomato leaves. Severe infestations during hot, dry weather can defoliate the crop. Spray with neem oil solution or insecticidal soaps, paying close attention to leaf undersides.'),

-- Beans Advisories
('Phosphorus Fertilization for Legumes', 'Soil Health', 'Beans', 'Beans (cowpeas, kidney beans) form symbiotic nodules with Rhizobium bacteria to fix nitrogen, so nitrogen fertilizers are rarely needed. However, beans require phosphorus for strong root development and active nodulation. Apply Single Super Phosphate (SSP) or Di-Ammonium Phosphate (DAP) at planting.'),
('Bean Aphid and Thrip Control', 'Pest Control', 'Beans', 'Black aphids and thrips target bean flowers and young pods, causing flower drop and distorted pods. Apply a garlic-neem botanical extract spray or biological insecticides early. If chemical controls are used, spray after sunset when honeybees are not active to protect pollinators.'),
('Harvesting Dry Beans', 'Harvesting', 'Beans', 'For dry beans, harvest when the pods have turned yellow/brown and are dry to the touch, and the seeds rattle inside. Harvest in the morning to prevent the dry pods from splitting open (shattering) and dropping seeds onto the soil. Shell immediately and dry to under 12% moisture content before storage.'),

-- General Advisories
('Importance of Crop Rotation', 'General Advice', 'All', 'Always rotate cereal crops (Maize, Rice) with nitrogen-fixing legume crops (Beans, Groundnuts). Legumes improve soil fertility by adding organic nitrogen, and rotating crops breaks the lifecycle of pests and diseases specific to one plant family, keeping soil productive without high fertilizer costs.'),
('Composting Organic Farm Waste', 'Soil Health', 'All', 'Instead of burning crop residues after harvest, pile them with livestock manure and green leaves to make rich organic compost. Organic compost improves soil structure, enhances moisture retention in sandy soils, and provides slow-release nutrients essential for sustainable, low-cost farming.');

-- Seed a default admin/demo farmer account (password is "123456" encrypted with bcrypt)
INSERT INTO `users` (`username`, `password`, `fullname`, `location`, `latitude`, `longitude`) VALUES
('Myfarm', '$2y$10$8RLRkakj4hbDqldQ3B5F2.H8Rxq3KOqblo5zn.OlLpczKNahvJdTG', 'Lekan Bello', 'Lagos, Nigeria', 6.5244, 3.3792);
