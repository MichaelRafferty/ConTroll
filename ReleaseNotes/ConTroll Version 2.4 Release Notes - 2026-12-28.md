# ConTroll Version 2.4 Release Notes

## Version 2.4:
### Release Date: 2026-12-28

# Major Configuration Changes in 2.4:

* New Database Patches
  * 60: 2.4:
    * Added rounding to transaction for cash rounding
    * Moves GL definition to their own table with reference to GL Numbers from all other tables need GL items
    * Adds emergency contact info to the people tables
    * Adds emergency contact flag to mark the field required in the age table so various ages can require data in that field
  * New dateRanges table for price breaks into a common table. This allows adding/updating price breaks across multiple regs at the same time
  * Split of memList (membrerships) into memList and memListDates to make it easier to add/edit price breaks. In particular rules are based on memList so 
    adding new price breaks doesn't change the ruleset.
    * Note the patching of this can be problematic if the lables are the same across independent reg entries.  Before upgrading set the reg entires to unique 
      labels across for different membersips (not counting the price breaks).
    * They can be restored to the old labels after the upgrade
  * Several new custom text fields: see the patch for details
  * Support for Stripe terminals in the terminal table
  * Support for inclusive and exclusive tax fields in all money tables
      
* New/Changed/Deleted Config File Entries: 
  * reg_admin.ini:
    * cashRounding: in base currency units, what amount to round to.  For USD, currency unit is 100, so rounding would be 5 for $0.05.
    * javascript: in [log], new log file entry for errors captured from the client side javascript
    * in worldcon section
      * worldcon: must be 1 for enabling auto cancellation of WSFSNOM
      * wsfsCategory: memCategory of the WSFS memberships (default wsfs)
      * wsfsnomCategory: memCategory of the WSFS Nomination membership (default wsfsnom)
      * needWSFSCategoryList: comma separated list of memCategories that need to be WSFS members to purchase
  * reg_secret.ini:
    * lumiSalt: salt to use for computing LUMI password for busines meeting login
  * reg_conf.ini:
    * agePurchaseRestriction: ages not allowed to pay for memberships in the portal
    * ageRestriction: ages not allowed to login to the portal
    * pastdueDaysNext: When to include next payment in past due payments on plans
    * artistLogo, artistLogoAlt, artistLogoText: overrides of the logos for the Artist Portal
    * vendorLogo, vendorLogoAlt, vendorLogoText: overrides of the logos for the Vendor Portal
    * exhibitorLogo, exhibitorLogoAlt, exhibitorLogoText: overrides of the logos for the Exhibitor Portal
    * fanLogo, fanLogoAlt, fanLogoText: overrides of the logos for the Fan Portal
    * Receipt formatting items: 
      * sellerName: Name as to appear on receipts
      * sellerContactInfo: address or email address if desired
      * sellerTaxID: VAT/GST tax id line, if needed
      * showReceiptYear: include the con id in the receipt number

* New Scripts: None

# Major changes by application:
* All Applicatiomns
   * Support for adding an Emergency Contact field to the profile
   * Support for inclusive (price includes tax (VAT style)) and exclusive (tax is added to the price (Sales Tax))
   * Better highlighting of people with issues in their accounts (Ban, Deceased)
   * Use of the common Receipt Format and Library

## ConTroll: (Administrative Back End to the system)
* Additional options on registration list
   * P takes you to people-find to edit that person
   * M takes you to people-match to match that newperson
* GL code entry moved to Finance Tab
   * Use of GL Codes is now a select pulldown in other tabs
* Some reports have been moved to the General Reports tab to allow more users access to them
* One off conventions can see members as well as registrations in Reg Lookup
* Move of price breaks into a sub table/screen of the membership configuration
* More "Override Validation Checks" buttons to allow saving data even with missing fields
* Re-assign badge type in free badges until printed
* Reg-admin can assign rollover volunteer and volunteer in free badges
* Finance tabs for GL configuration and assignments
* Numerous improvements to Exhibitor Pages
* Art Control - Cleanup of Print row duplication issue

## Portal:
* Ages limits for access to and paying for memberships are now supported in the portal.
* Improved handling of pay selected memberships
* Highlighting managed people with issues and locking access to changing them
* Better handling of "expired" memberships (those which are not paid and are past their price break end date)

## Atcon:
* Support for cash rounding in square and stripe
   * Square via the OrderRoundingAdjustment field of the order
   * Stripe via a metadata value on the payment record
   * Rounding amount is maintained in the transaction table
   * Payment is the actual amount paid
* Support for auto polling the terminal for completion of the payment
* Support for Stripe Terminals
* Better barcode scanner support in Art Show Cashier and Art Inventory
* Addition of Alternate Art Item Pickup People assignment

## Exhibitor (Artist/Vendor/Exhibitor/Fan Portals)
* Addition of overrides of the logos on a per portal basis

# Wrike Items Closed:
* 5 cent rounding causes Art Show Cashier to fail
* Ad-Hoc location in art inventory
* Add ability for bundles for exhibitors payments for the included and additional memberships
* Add Button to Reg list that takes you directly to People record
* add download only function ability to registration list
* Add new heading to Registration Counts report
* add new mapping table for GL Num to GL Label
* add note block to "reg admin edit reg"
* add tab to finance tab for gl code editing
* adding emergency contact to profile
* allow exibitor emails sent via sendEmail.php to use the exhibitorsReagionYear email
* allow for separate logos for each portal type
* Art Control should not fetch sales records from print/nfs
* Block changes and paying for members with issues
* bug in not updating age if age is null in buying a membership and age is not all
* Bundles need to expand when saved to the cart in atcon regpos and registration pos
* cannot pay for a $0 order
* Client Side Javascript Error Logging to Server
* config editor and double quotes
* determine a list of reports to also add to gen_reports users and make menu/perm changes
* Enhance Reprint Receipt Functions
* enhancements to year rollover code
* Force unpaid WSFS to Pay in all Reg Payments initiated by member
* hasWSFS for Worldcon Business Meeting
* Highlight Deceased members in pink in Search Reg list in Reg Admin
* in change email if email is not ours offer go to add the validation start stuff
* Limit purchase to configurable ages
* Memlist split into parent child on date ranges
* move email permissions to reg-admin from admin
* need more room before yearhead in sortorder renumber
* New config option for number of days before due date it adds the next payment to a past due
* New Manager/managed Report
* override on save with errors is needed for confirm and pay
* payment plan support for taxes in Square needs partial payment tracking
* Poll (auto) for terminal purchases
* portal add to cart: load manager memberships to all memberships to allow rules to detect age requirements
* Purchasing a WSFS should Cancel a WSFSnom
* reglookup-add people w/o memberships for one-off cons
* Report for Website:  Full Name, Membership Type (summary), WSFS, Virtual, Attending, Friend (no age), Only include people who agree to be on the website in policies.
* split off logo text per portal
* stripe terminal support
* Update exhibitor profile to put country at the top of the address and enfoce rules
