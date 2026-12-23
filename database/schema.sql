-- Axis · MySQL 8.0 · Run once in an empty database.
SET NAMES utf8mb4;

CREATE TABLE `Address` (
  `AddressID` int NOT NULL,
  `UserID` int DEFAULT NULL,
  `Name` varchar(100) DEFAULT NULL,
  `ContactNo` varchar(20) DEFAULT NULL,
  `Address1` varchar(255) DEFAULT NULL,
  `Address2` varchar(255) DEFAULT NULL,
  `Address3` varchar(255) DEFAULT NULL,
  `Postcode` varchar(10) DEFAULT NULL,
  `State` varchar(100) DEFAULT NULL,
  `Country` varchar(100) DEFAULT NULL,
  `IsDefault` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Attribute` (
  `AttributeID` int NOT NULL,
  `Name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Banners` (
  `id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text,
  `image` longblob,
  `button_text` varchar(50) DEFAULT NULL,
  `button_link` text,
  `display_order` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Brand` (
  `BrandID` int NOT NULL,
  `Name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Cart_Products` (
  `SKU` int NOT NULL,
  `UserID` int NOT NULL,
  `Quantity` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Category` (
  `CategoryID` int NOT NULL,
  `Name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Image` (
  `ImageID` int NOT NULL,
  `ProductID` int DEFAULT NULL,
  `ImageData` longblob,
  `Primary` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `OrderStatus` (
  `StatusID` tinyint UNSIGNED NOT NULL,
  `Code` varchar(50) NOT NULL,
  `Label` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Order_Product` (
  `SKU` int NOT NULL,
  `OrderID` int NOT NULL,
  `Quantity` int DEFAULT NULL,
  `UnitPrice` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Payment` (
  `PaymentID` int NOT NULL,
  `OrderID` int NOT NULL,
  `Gateway` varchar(50) NOT NULL,
  `GatewayPaymentID` varchar(191) NOT NULL,
  `PaymentIntentID` varchar(191) DEFAULT NULL,
  `Amount` double NOT NULL,
  `Currency` varchar(10) NOT NULL DEFAULT 'MYR',
  `CardBrand` varchar(50) DEFAULT NULL,
  `CardLast4` varchar(10) DEFAULT NULL,
  `Status` varchar(50) NOT NULL,
  `RawPayload` json DEFAULT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Product` (
  `ProductID` int NOT NULL,
  `Name` varchar(255) DEFAULT NULL,
  `BrandID` int DEFAULT NULL,
  `CategoryID` int DEFAULT NULL,
  `Desc` text,
  `Deleted` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `PromoCode` (
  `PromoCode` int NOT NULL,
  `Code` varchar(10) NOT NULL,
  `PromoName` varchar(100) NOT NULL,
  `PromoDesc` text,
  `DiscountRate` double NOT NULL,
  `MinOrderAmount` double NOT NULL DEFAULT '0',
  `Availability` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Sales_Order` (
  `OrderID` int NOT NULL,
  `AddressID` int DEFAULT NULL,
  `UserID` int DEFAULT NULL,
  `PromoCode` int DEFAULT NULL,
  `DeliveryCharge` double DEFAULT NULL,
  `FinalPrice` double DEFAULT NULL,
  `BeforePrice` double DEFAULT NULL,
  `DiscountAmount` double DEFAULT NULL,
  `StatusID` tinyint UNSIGNED DEFAULT NULL,
  `OrderDate` datetime DEFAULT NULL,
  `ExpiresAt` datetime DEFAULT NULL,
  `DeliverDate` datetime DEFAULT NULL,
  `CancelDate` datetime DEFAULT NULL,
  `PaidAt` datetime DEFAULT NULL,
  `PayRefNo` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `SKU` (
  `SKU` int NOT NULL,
  `ProductID` int DEFAULT NULL,
  `VariantName` varchar(100) DEFAULT NULL,
  `Quantity` int DEFAULT NULL,
  `Price` double DEFAULT NULL,
  `Availability` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `User` (
  `UserID` int NOT NULL,
  `Username` varchar(100) DEFAULT NULL,
  `Password` varchar(255) DEFAULT NULL,
  `Email` varchar(255) DEFAULT NULL,
  `DOB` date DEFAULT NULL,
  `Role` int DEFAULT NULL,
  `Status` tinyint(1) DEFAULT '1',
  `CreatedAt` datetime DEFAULT CURRENT_TIMESTAMP,
  `OTP` varchar(10) DEFAULT NULL,
  `OTPExpiry` timestamp NULL DEFAULT NULL,
  `GoogleID` varchar(255) DEFAULT NULL,
  `ProfilePicture` longblob,
  `EmailVerified` tinyint(1) DEFAULT '0',
  `LastLogin` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `Variant_Attribute` (
  `SKU` int NOT NULL,
  `AttributeID` int NOT NULL,
  `Value` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE `Address`
  ADD PRIMARY KEY (`AddressID`),
  ADD KEY `UserID` (`UserID`);

ALTER TABLE `Attribute`
  ADD PRIMARY KEY (`AttributeID`);

ALTER TABLE `Banners`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `Brand`
  ADD PRIMARY KEY (`BrandID`);

ALTER TABLE `Cart_Products`
  ADD PRIMARY KEY (`SKU`,`UserID`),
  ADD KEY `UserID` (`UserID`);

ALTER TABLE `Category`
  ADD PRIMARY KEY (`CategoryID`);

ALTER TABLE `Image`
  ADD PRIMARY KEY (`ImageID`),
  ADD KEY `ProductID` (`ProductID`);

ALTER TABLE `OrderStatus`
  ADD PRIMARY KEY (`StatusID`),
  ADD UNIQUE KEY `Code` (`Code`);

ALTER TABLE `Order_Product`
  ADD PRIMARY KEY (`SKU`,`OrderID`),
  ADD KEY `OrderID` (`OrderID`);

ALTER TABLE `Payment`
  ADD PRIMARY KEY (`PaymentID`),
  ADD KEY `idx_payment_order` (`OrderID`),
  ADD KEY `idx_payment_gateway_id` (`GatewayPaymentID`),
  ADD KEY `idx_payment_intent_id` (`PaymentIntentID`);

ALTER TABLE `Product`
  ADD PRIMARY KEY (`ProductID`),
  ADD KEY `BrandID` (`BrandID`),
  ADD KEY `CategoryID` (`CategoryID`);

ALTER TABLE `PromoCode`
  ADD PRIMARY KEY (`PromoCode`),
  ADD KEY `idx_promocode_code` (`Code`);

ALTER TABLE `Sales_Order`
  ADD PRIMARY KEY (`OrderID`),
  ADD KEY `PromoCode` (`PromoCode`),
  ADD KEY `AddressID` (`AddressID`),
  ADD KEY `UserID` (`UserID`),
  ADD KEY `StatusID` (`StatusID`);

ALTER TABLE `SKU`
  ADD PRIMARY KEY (`SKU`),
  ADD KEY `ProductID` (`ProductID`);

ALTER TABLE `User`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `GoogleID` (`GoogleID`),
  ADD KEY `idx_google_id` (`GoogleID`);

ALTER TABLE `Variant_Attribute`
  ADD PRIMARY KEY (`SKU`,`AttributeID`),
  ADD KEY `AttributeID` (`AttributeID`);

ALTER TABLE `Address`
  MODIFY `AddressID` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `Attribute`
  MODIFY `AttributeID` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `Banners`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `Brand`
  MODIFY `BrandID` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `Category`
  MODIFY `CategoryID` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `Image`
  MODIFY `ImageID` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `OrderStatus`
  MODIFY `StatusID` tinyint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `Payment`
  MODIFY `PaymentID` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `Product`
  MODIFY `ProductID` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `PromoCode`
  MODIFY `PromoCode` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `Sales_Order`
  MODIFY `OrderID` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `SKU`
  MODIFY `SKU` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `User`
  MODIFY `UserID` int NOT NULL AUTO_INCREMENT;

ALTER TABLE `Address`
  ADD CONSTRAINT `address_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `User` (`UserID`);

ALTER TABLE `Cart_Products`
  ADD CONSTRAINT `cart_products_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `User` (`UserID`),
  ADD CONSTRAINT `cart_products_ibfk_2` FOREIGN KEY (`SKU`) REFERENCES `SKU` (`SKU`);

ALTER TABLE `Image`
  ADD CONSTRAINT `image_ibfk_1` FOREIGN KEY (`ProductID`) REFERENCES `Product` (`ProductID`);

ALTER TABLE `Order_Product`
  ADD CONSTRAINT `order_product_ibfk_1` FOREIGN KEY (`OrderID`) REFERENCES `Sales_Order` (`OrderID`),
  ADD CONSTRAINT `order_product_ibfk_2` FOREIGN KEY (`SKU`) REFERENCES `SKU` (`SKU`);

ALTER TABLE `Payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`OrderID`) REFERENCES `Sales_Order` (`OrderID`);

ALTER TABLE `Product`
  ADD CONSTRAINT `product_ibfk_1` FOREIGN KEY (`BrandID`) REFERENCES `Brand` (`BrandID`),
  ADD CONSTRAINT `product_ibfk_2` FOREIGN KEY (`CategoryID`) REFERENCES `Category` (`CategoryID`);

ALTER TABLE `Sales_Order`
  ADD CONSTRAINT `sales_order_ibfk_1` FOREIGN KEY (`PromoCode`) REFERENCES `PromoCode` (`PromoCode`),
  ADD CONSTRAINT `sales_order_ibfk_2` FOREIGN KEY (`AddressID`) REFERENCES `Address` (`AddressID`),
  ADD CONSTRAINT `sales_order_ibfk_3` FOREIGN KEY (`UserID`) REFERENCES `User` (`UserID`),
  ADD CONSTRAINT `sales_order_ibfk_4` FOREIGN KEY (`StatusID`) REFERENCES `OrderStatus` (`StatusID`);

ALTER TABLE `SKU`
  ADD CONSTRAINT `sku_ibfk_1` FOREIGN KEY (`ProductID`) REFERENCES `Product` (`ProductID`);

ALTER TABLE `Variant_Attribute`
  ADD CONSTRAINT `variant_attribute_ibfk_1` FOREIGN KEY (`SKU`) REFERENCES `SKU` (`SKU`),
  ADD CONSTRAINT `variant_attribute_ibfk_2` FOREIGN KEY (`AttributeID`) REFERENCES `Attribute` (`AttributeID`);
