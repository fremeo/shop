<?php
return [
	'PAYMENT' => [ # Zahlungsarten
		'Active' => ['Type' => 'checkbox'],
		'Sort' => ['Type' => 'int'], # Sortierreihenfolge
		'D' => [
			'LANGUAGE' => [
				'Title' => ['Type' => 'text'], # z.B. "PayPal"
				'Description' => ['Type' => 'text'], # Beschreibung der Zahlungsart
			],
			'ATTRIBUTE' => [
				'Active' => ['Type' => 'checkbox'],
				'D' => [
					'ITEM' => [
						'D' => [
							'PROPERTY' => [
								'Value' => ['Type' => 'text'],
								'D' => [
									'LANGUAGE' => [
										'Value' => ['Type' => 'text'],
									],
								],
							],
						],
					],
				],
			],
		],
	],

	'SHIPPING' => [ # Versandarten
		'Active' => ['Type' => 'checkbox'],
		'TrackingUrl' => ['Type' => 'text'], # Tracking-URL für den Versanddienstleister z.B. "https://www.dhl.de/de/privatkunden.html?tracking-id={trackingId}"
		'D' => [
			'LANGUAGE' => [
				'Title' => ['Type' => 'text'], # Title z.B: DHL
				'Description' => ['Type' => 'text'], # Beschreibung z.B: DHL Versanddienstleister
			],
			'ATTRIBUTE' => [
				'Active' => ['Type' => 'checkbox'],
				'D' => [
					'ITEM' => [ # Attribute können mehrfach zugewiesen werden, bzw. Property eines Attributs kann mehrfach pro Attribute zugeordnet werden
						'D' => [
							'PROPERTY' => [ # Attribute können Property enthalten, müssen aber nicht.
								'Value' => ['Type' => 'text'],
								'D' => [
									'LANGUAGE' => [
										'Value' => ['Type' => 'text'],
									],
								],
							],
						],
					],
				],
			],
		],
	],
	
	'NAVIGATION_NODE' => [ # Navigationsknoten
		'Active' => ['Type' => 'checkbox'],
		'ParentId' => ['Type' => 'id', 'ForeignKey' => 1], # ID des übergeordneten Navigationsknotens
		'Sort' => ['Type' => 'int'], # Sortierreihenfolge
		
		'D' => [
			'LANGUAGE' => [
				'Title' => ['Type' => 'text'],
				#'BreadcrumbTitle' => ['Type' => 'text'], # Titel der Vorfahren, ohne eigenen Titel
				'LinkId' => ['Type' => 'id', 'ForeignKey' => 1], # ID des verlinkten Elements, z.B. eine Seite oder ein Artikel
			],
			# ASSIGNMENT
			'PRODUCT_TYPE' => [ # Zuordnung zu einem Produkttyps
				'Active' => ['Type' => 'checkbox'],
			],/*
			'ATTRIBUTE' => [ # Zuordnung zu einem Attribut
				'Active' => ['Type' => 'checkbox'],
				'OPERATION' => ['Type' => 'text'], # Operation für die Zuordnung, z.B. "include" oder "exclude"
				'Value' => ['Type' => 'id', 'ForeignKey' => 1], # ID des zugeordneten Attributs
			],
			'ARTICLE' => [ # Zuordnung zu einem Artikel
				'Active' => ['Type' => 'checkbox'],
				'Exclude' => ['Type' => 'checkbox'], # Gibt an, ob der Artikel von der Zuordnung ausgeschlossen ist
			],*/
			'FILTER' => [
				'Active' => ['Type' => 'checkbox'],
				'AttributeId' => ['Type' => 'id', 'ForeignKey' => 1], # ID des zugeordneten Attributs
				'Sort' => ['Type' => 'int'], # Sortierreihenfolge
				'DisplayType' => ['Type' => 'text'], # z.B. "dropdown", "checkbox", "radio", "range"
				'D' => [
					
					'PROPERTY' => [
						'PropertyIds' => ['Type' => 'text'], # IDs der zugeordneten Properties, z.B. "Id1|Id2"							'MatchMode' => ['Type' => 'text', 'enum' => ['OR', 'AND']], # Verknuepfung ausgewaehlter Werte innerhalb der Gruppe						#'PropertyId' => ['Type' => 'id', 'ForeignKey' => 1], # ID des zugeordneten Property
						'Sort' => ['Type' => 'int'], # Sortierreihenfolge
						'D' => [
							'OPTION' => [
								'Values' => ['Type' => 'json'],
								'Sort' => ['Type' => 'int'],
							],
						],
					],
				]
			]
		],
	],
	'PRODUCT_TYPE' => [ # Hierarchie der Produkttypen
		'Active' => ['Type' => 'checkbox'],
		'ParentId' => ['Type' => 'id', 'ForeignKey' => 1], # ID des übergeordneten Produkttyps
		'BreadcrumbIds' => ['Type' => 'text'], # z.B. "Id1|Id2" es wird nicht die eigene ID aufgenommen
		'D' => [
			'LANGUAGE' => [
				'Title' => ['Type' => 'text'],	# z.B. Produkttyp-Titel
				'BreadcrumbTitle' => ['Type' => 'text'], # Titel der Vorfahren, ohne eigenen Titel
			],
			'ATTRIBUTE' => [
				'Active' => ['Type' => 'checkbox'],
				'Sort' => ['Type' => 'int'], # Sortierreihenfolge
				#'isFilterable' => ['Type' => 'checkbox'], # Gibt an, ob das Attribut als Filter in Listen verwendet werden kann
				#'isSpecial' => ['Type' => 'checkbox'], # Ist ein spezielles Attribut dass nicht automatisch in Listing mit ausgegeben wird, z.b. Artikel Beschreibung
				'ItemMin' => ['Type' => 'int'], # Mindestanzahl der Elemente wird vererbt an unter kategorien, wenn gesetzt überschreibt den wert von ober kategorie oder vom Attribute selbst
				'ItemMax' => ['Type' => 'int'], # Höchstanzahl der Elemente wird vererbt an unter kategorien, wenn gesetzt überschreibt den wert von ober kategorie oder vom Attribute selbst
				'D' => [
					'PROPERTY' => [ # nur gültig, wenn StructureType 'object' oder 'collection' ist
						'Active' => ['Type' => 'checkbox'],
						'Required' => ['Type' => 'checkbox'],
						'I18n' => ['Type' => 'checkbox'], # Erbt vom Attribut oder uebergeordneten Produkttyp
						'FieldType' => ['Type' => 'text', 'enum' => ['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput']],
						'Enum' => ['Type' => 'json'], # vordefinierte Auswahl möglichkeiten
						'EnumState' => ['Type' => 'text', 'Enum' => ['prepend', 'append', 'overwrite']], # Optional, nur wenn Enum werte gesetzt sind, muss hier definiert werden, wie sie behandelt werden sollen
						'D' => [
							'LANGUAGE' => [
								'Enum' => ['Type' => 'json'], # Nur bei I18N aktiv, enthält die übersetzten Enum Werte
							],
						],
					],
				],
			],
		],
	],
/*
	'ATTRIBUTE_SET' => [ # Veraltet; Attribute werden ueber Produkttypen an Artikel vererbt.
		'Active' => ['Type' => 'checkbox'],
		'D' => [
			'LANGUAGE' => [
				'Title' => ['Type' => 'text'],
			],
			'ATTRIBUTE_GROUP' => [
				'Active' => ['Type' => 'checkbox'],
				'CustomerGroup' => ['Type' => 'multiselect'],
				'D' => [
					'LANGUAGE' => [
						'Title' => ['Type' => 'text'],
					],
					'ATTRIBUTE' => [
						'Active' => ['Type' => 'checkbox'],
						'FieldType' => ['Type' => 'text', 'enum' => ['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput']],
						'StructureType'	=> ['Type' => 'text', 'enum' => ['simple', 'object', 'collection']], # Defines the structure type of the attribute
						'ItemMin' => ['Type' => 'int'], # nur gültig, wenn StructureType 'collection' ist
						'ItemMax' => ['Type' => 'int'], # nur gültig, wenn StructureType 'collection' ist
						#'AssignMode' => ['Type' => 'text', 'Enum' => ['prepend', 'append', 'overwrite']],
						'D' => [
						'PROPERTY' => [ # nur gültig, wenn StructureType 'object' oder 'collection' ist
							'Active' => ['Type' => 'checkbox'],
							'Required' => ['Type' => 'checkbox'],
							'FieldType' => ['Type' => 'text', 'enum' => ['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput']],
							'Enum' => ['Type' => 'json'],
							'EnumState' => ['Type' => 'text', 'Enum' => ['prepend', 'append', 'overwrite']],
							'D' => [
								'LANGUAGE' => [
									'Enum' => ['Type' => 'json'],
								]
						],
					]]],
				],
			],
		],
	],
*/

	'ATTRIBUTE' => [
		'Active' => ['Type' => 'checkbox'],
		#Attribute können unter Artikel, Versandarten, Zahlungsarten, Lieferanten vorkommen. Markierung um die Attribute je sektion zu unterscheiden
		'Section' => ['Type' => 'select', 'enum' => ['ARTICLE', 'SHIPPING', 'PAYMENT', 'SUPPLIER']], # z.B. 'article', 'shipping', 'payment', 'supplier'
		'Sort' => ['Type' => 'number'],
		'Role' => ['Type' => 'select', 'enum' => ['Core', 'Spec'] ], # Core = Kernattribut, Spec = Spezielles Attribut
		#'isFilterable' => ['Type' => 'checkbox'], # Gibt an, ob das Attribut als Filter in Listen verwendet werden kann
		#'isSpecial' => ['Type' => 'checkbox'], # Ist ein spezielles Attribut dass nicht automatisch in Listign mit ausgegeben wird, z.b. Artikel Beschreibung
		'ItemMin' => ['Type' => 'int'], # Mindestanzahl der Elemente wird an Produkttypen vererbt
		'ItemMax' => ['Type' => 'int'], # Höchstanzahl der Elemente wird an Produkttypen vererbt
		#'FieldType' => ['Type' => 'text', 'enum' => ['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput']],
		#'I18n' => ['Type' => 'checkbox'],
		#'Enum' => ['Type' => 'json'], # eintrag als JSON-Array
		#'StructureType'	=> ['Type' => 'text', 'enum' => ['simple', 'object', 'collection']], # Defines the structure type of the attribute
		'D' => [
			'PROPERTY' => [ # Property können Atribute enthalten, müssen aber nicht.
				'Active' => ['Type' => 'checkbox'],
				'Sort' => ['Type' => 'number'],
				'Required' => ['Type' => 'checkbox'],
				'FieldType' => ['Type' => 'text', 'enum' => ['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput']],
				'I18n' => ['Type' => 'checkbox'], # Internationalisierung wird an Produkttypen vererbt
				'Enum' => ['Type' => 'json'],
				'D' => [
					'LANGUAGE' => [ # Property Name z.B: value = 100, einheit = cm
						'Title' => ['Type' => 'text'],
						'Description' => ['Type' => 'text'],
						'Enum' => ['Type' => 'json'],
				]],
			],
			'LANGUAGE' => [ # Attribut Name z.b. Breite
				'Title' => ['Type' => 'text'],
				'Description' => ['Type' => 'text'],
				'Enum' => ['Type' => 'json'],
			],
		],
	],/* Kann ggf. als Artikel Attribut abgebildet werden 
	'SET' => [ # Artikel-Set
		'Active' => ['Type' => 'checkbox'],
		'ArticleId' => ['Type' => 'id'],
		'Stock' => ['Type' => 'number'],
		'Unit' => ['Type' => 'text']
	],*/
	'ARTICLE' => [
		'Active' => ['Type' => 'checkbox'],
		'ProductTypeId' => ['Type' => 'id'],
		#'AttributeSetId' => ['Type' => 'id'],
		#'AttributeGroupId' => ['Type' => 'id'],
		'ParentId' => ['Type' => 'id', 'ForeignKey' => 1],
		'VariantImageState' => ['Type' => 'text'],
		'D' => [
			/* # Wurde durch Attribute Inventory ersetzt, daher auskommentiert 
			'STOCK' => [
				'Active' => ['Type' => 'checkbox'],
				'WAREHOUSE' => ['Type' => 'id'],
				'Stock' => ['Type' => 'number'],
			],*/
			'CUSTOMERGROUP' => [ # Kundenspezifische Eigenschaften, z.b. für Idividuelle Preise wie spezielle Preise pro Kundengruppe
				'Active' => ['Type' => 'checkbox'],
				'Value' => ['Type' => 'text'],
				'D' => ['ATTRIBUTE' => ['D' => ['ITEM' => ['D' => ['PROPERTY' => [
					'Active' => ['Type' => 'checkbox'],
					'Value' => ['Type' => 'text'],
					'D' => [ 'LANGUAGE' => [
						'Value' => ['Type' => 'text'],
					]]
				]]]]]],
			],
			'ATTRIBUTE' => [
				'Active' => ['Type' => 'checkbox'],
				#'Value' => ['Type' => 'text'], # Nicht lokalisierter Simple-Wert
				'D' => [
					/*'PROPERTY' => [
						#'Active' => ['Type' => 'checkbox'],
						'Value' => ['Type' => 'text'],
						'D' => [
							'LANGUAGE' => [
								'Value' => ['Type' => 'text'],
							]
						]
					],*/
					'ITEM' => [ # Attribute können mehrfach zum Artikel zugewiesen werden, bzw. Property eines Attributs kann mehrfach pro Attribute zugeordnet werden
						'D' => [
							'PROPERTY' => [ # Attribute können Property enthalten, müssen aber nicht.
								#'Active' => ['Type' => 'checkbox'],
								'Value' => ['Type' => 'text'],
								'D' => [
									'LANGUAGE' => [
										'Value' => ['Type' => 'text'],
								]
							],
						]
					]],
				],
			],
		],
	],
/* # Idee zur Kundengruppen Spezifischen Attribute diese in Kategorien zu gefügt werden und je kategorie verändert werden können. Kunden Gruppen Attribute geten dann als vorrangig
# Problem, wenn nur bei Preis Attribut nur % Rabatt eingetragen wird, dass die restlichen Propertys nicht entfernt werden. Es soll zwar überschreibend gelten, aber mann soll auch wiederum je Kunden Gruppe die Atributewerte neu konfigurieren zu müssen.
	'CustomerGroup' => [
		'Active' => ['Type' => 'checkbox'],
		'Name' => ['Type' => 'text'],
		'D' => [
			'ATTRIBUTE' => [
				'D' => [
					'ITEM' => [
						'D' => [
							'PROPERTY' => [
								'Active' => ['Type' => 'checkbox'],
								'Value' => ['Type' => 'text'],
								'D' => [
									'LANGUAGE' => [
										'Value' => ['Type' => 'text'],
									]
								],
							]
						]
					]
				]
			]
		]
	],
*/
	'ACCOUNT' => [
		'Active' => ['Type' => 'checkbox'],
		'UserId' => ['Type' => 'id'],	# Master user ID for the account
		'CustomerGroupId' => ['Type' => 'id'], # Zuordnung der Kundengruppe
		'Name'	 => ['Type' => 'text'],
		'Number' => ['Type' => 'text'],
		'InvoiceAddressId' => ['Type' => 'id'],
		'D' => [
		'USER' => [
			'Active' => ['Type' => 'checkbox'],
			'Role' => ['Type' => 'text'],	# admin, user
		],
		'ADDRESS' => [
			'Active' => ['Type' => 'checkbox'],
			'FName' => ['Type' => 'text'],
			'LName' => ['Type' => 'text'],
			'Street' => ['Type' => 'text'],
			'HNumber' => ['Type' => 'text'],
			'Postcode' => ['Type' => 'text'],
			'City' => ['Type' => 'text'],
			'CountryId' => ['Type' => 'id'],
			'Phone' => ['Type' => 'text'],
			'Mail' => ['Type' => 'text'],
		],
		'MEMO' => [
			'Active' => ['Type' => 'checkbox'],
			'Name' => ['Type' => 'text'],
			'UserId' => ['Type' => 'id'],
			'D' => ['ARTICLE' => [
				'Active' => ['Type' => 'checkbox'],
				'Quantity' => ['Type' => 'number']
			]],
		],
		'ORDER' => [
			'Active' => ['Type' => 'checkbox'],
			'CustomerId' => ['Type' => 'id'],
			'Number' => ['Type' => 'text'],
			'DateTime' => ['Type' => 'text'],
			'PaymentId' => ['Type' => 'id'],
			'FName' => ['Type' => 'text'],
			'LName' => ['Type' => 'text'],
			'Street' => ['Type' => 'text'],
			'HNumber' => ['Type' => 'text'],
			'Postcode' => ['Type' => 'text'],
			'City' => ['Type' => 'text'],
			'CountryId' => ['Type' => 'id'],
			'Phone' => ['Type' => 'text'],
			'Mail' => ['Type' => 'text'],
			'D' => [
				'ARTICLE' => [
					'Active' => ['Type' => 'checkbox'],
					'Number' => ['Type' => 'text'],
					'Title' => ['Type' => 'text'],
					'Stock' => ['Type' => 'text'],
					'Unit' => ['Type' => 'text'],
					'Price' => ['Type' => 'text'],
				],
				'DELIVERY' => [
					'Active' => ['Type' => 'checkbox'],
					'FName' => ['Type' => 'text'],
					'LName' => ['Type' => 'text'],
					'Street' => ['Type' => 'text'],
					'HNumber' => ['Type' => 'text'],
					'Postcode' => ['Type' => 'text'],
					'City' => ['Type' => 'text'],
					'CountryId' => ['Type' => 'id'],
					'Phone' => ['Type' => 'text'],
					'Mail' => ['Type' => 'text'],
					'ShippingId' => ['Type' => 'id'],
					'Status' => ['Type' => 'text'],
					'ShippedDate' => ['Type' => 'text'],
					'TrackingNumber' => ['Type' => 'text'],
					'D' => ['ARTICLE' => [
						'Active' => ['Type' => 'checkbox'],
						'Number' => ['Type' => 'text'],
						'Title' => ['Type' => 'text'],
						'Stock' => ['Type' => 'text'],
						'Weight' => ['Type' => 'text'],
					]],
				],
			],
		],
		],
	],
];
